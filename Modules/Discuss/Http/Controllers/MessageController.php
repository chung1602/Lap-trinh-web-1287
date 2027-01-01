<?php

namespace Modules\Discuss\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Modules\Discuss\Models\Message;
use Modules\Discuss\Services\ChannelAccess;
use Modules\Discuss\Services\MessageService;

class MessageController
{
    public function __construct(private MessageService $messages, private ChannelAccess $access) {}

    public function index(Request $request, int $channel): JsonResponse
    {
        $data = $request->validate(['before' => ['sometimes', 'integer', 'min:1'], 'limit' => ['sometimes', 'integer', 'between:1,100']]);
        $model = $this->access->visibleChannel($request->user(), $channel);
        $limit = (int) ($data['limit'] ?? config('discuss_options.page_size'));
        $rows = $this->access->visibleMessages($request->user(), $model)
            ->when($data['before'] ?? null, fn ($q, $before) => $q->where('id', '<', $before))
            ->orderByDesc('id')->limit($limit + 1)->get();
        $more = $rows->count() > $limit;
        $page = $rows->take($limit)->reverse()->values();

        return response()->json(['data' => $this->present($page), 'next_before' => $more ? $page->first()->id : null]);
    }

    public function thread(Request $request, int $message): JsonResponse
    {
        [$channel, $model] = $this->access->visibleMessage($request->user(), $message);
        $rootId = $model->thread_root_id ?? $model->id;
        $rows = $this->access->visibleMessages($request->user(), $channel)
            ->where(fn ($q) => $q->where('id', $rootId)->orWhere('thread_root_id', $rootId))->orderBy('id')->get();

        return response()->json(['data' => $this->present($rows), 'thread_root_id' => $rootId]);
    }

    public function store(Request $request, int $channel): JsonResponse
    {
        $data = $request->validate([
            'request_key' => ['required', 'uuid'],
            'body' => $this->bodyRules(),
            'reply_to_id' => ['nullable', 'integer'],
        ]);
        [$message, $created] = $this->messages->send($request->user(), $channel, strtolower($data['request_key']),
            $data['body'], isset($data['reply_to_id']) ? (int) $data['reply_to_id'] : null);

        return response()->json(['data' => $this->present(collect([$message]))[0]], $created ? 201 : 200);
    }

    public function update(Request $request, int $message): JsonResponse
    {
        $data = $request->validate(['body' => $this->bodyRules(), 'version' => ['required', 'integer']]);
        $model = $this->messages->edit($request->user(), $message, $data['body'], (int) $data['version']);

        return response()->json(['data' => $this->present(collect([$model]))[0]]);
    }

    public function recall(Request $request, int $message): JsonResponse
    {
        $data = $request->validate(['version' => ['required', 'integer']]);
        $model = $this->messages->recall($request->user(), $message, (int) $data['version']);

        return response()->json(['data' => $this->present(collect([$model]))[0]]);
    }

    public function read(Request $request, int $channel): JsonResponse
    {
        $data = $request->validate(['message_id' => ['required', 'integer']]);
        $this->messages->markRead($request->user(), $channel, (int) $data['message_id']);

        return response()->json(null, 204);
    }

    private function bodyRules(): array
    {
        return ['required', 'string', 'max:'.config('discuss_options.message_max_length')];
    }

    /** Tin đã thu hồi không bao giờ trả nội dung; request_key/hash không trả ra ngoài. */
    private function present(Collection $messages): Collection
    {
        $names = User::whereKey($messages->pluck('sender_id')->unique())->pluck('name', 'id');

        return $messages->map(fn (Message $m) => [
            'id' => $m->id, 'channel_id' => $m->channel_id, 'sender_id' => $m->sender_id,
            'sender_name' => $names[$m->sender_id] ?? '?', 'body' => $m->recalled_at ? null : $m->body,
            'reply_to_id' => $m->reply_to_id, 'thread_root_id' => $m->thread_root_id, 'version' => $m->version,
            'created_at' => $m->created_at->toIso8601String(), 'edited_at' => $m->edited_at?->toIso8601String(),
            'recalled' => $m->recalled_at !== null,
        ])->values();
    }
}
