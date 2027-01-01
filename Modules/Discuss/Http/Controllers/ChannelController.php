<?php

namespace Modules\Discuss\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Discuss\Models\Channel;
use Modules\Discuss\Models\Member;
use Modules\Discuss\Services\ChannelAccess;
use Modules\Discuss\Services\ChannelService;

class ChannelController
{
    public function __construct(private ChannelService $channels, private ChannelAccess $access) {}

    public function index(Request $request): JsonResponse
    {
        $mine = Member::where('user_id', $request->user()->id)->whereNull('removed_at')->pluck('role', 'channel_id');
        $list = Channel::where(fn ($q) => $q->where('privacy', 'public')->orWhereIn('id', $mine->keys()))
            ->orderBy('name')->orderBy('id')->get();

        return response()->json(['data' => $list->map(fn (Channel $c) => $this->present($c, $mine->get($c->id)))]);
    }

    /** Danh sách người có thể mời: chỉ id và tên. */
    public function users(): JsonResponse
    {
        return response()->json(['data' => User::orderBy('name')->get()
            ->filter(fn (User $u) => $u->can('access Discuss'))
            ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name])->values()]);
    }

    public function show(Request $request, int $channel): JsonResponse
    {
        $model = $this->access->visibleChannel($request->user(), $channel);
        $role = $this->access->activeMember($model->id, $request->user()->id)?->role;
        // Danh sách thành viên chỉ dành cho thành viên.
        $members = $role ? Member::where('channel_id', $model->id)->whereNull('removed_at')->orderBy('id')->get() : collect();
        $names = User::whereKey($members->pluck('user_id'))->pluck('name', 'id');

        return response()->json(['data' => $this->present($model, $role) + [
            'members' => $members->map(fn (Member $m) => ['user_id' => $m->user_id, 'name' => $names[$m->user_id] ?? '?', 'role' => $m->role])->values(),
        ]]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'purpose' => ['required', 'string', 'max:2000'],
            'privacy' => ['required', Rule::in(['private', 'public'])],
            'type' => ['sometimes', Rule::in(config('discuss_options.channel_types'))],
            'member_ids' => ['sometimes', 'array', 'max:200'],
            'member_ids.*' => ['integer'],
        ]);
        $channel = $this->channels->create($request->user(), $data);

        return response()->json(['data' => $this->present($channel, 'owner')], 201);
    }

    public function addMember(Request $request, int $channel): JsonResponse
    {
        $data = $request->validate(['user_id' => ['required', 'integer'], 'role' => ['sometimes', Rule::in(['member'])]]);
        $model = $this->channels->addMember($request->user(), $channel, (int) $data['user_id']);

        return response()->json(['data' => ['version' => $model->version]], 201);
    }

    public function join(Request $request, int $channel): JsonResponse
    {
        $model = $this->channels->join($request->user(), $channel);

        return response()->json(['data' => ['version' => $model->version]]);
    }

    public function changeRole(Request $request, int $channel, int $user): JsonResponse
    {
        $data = $request->validate(['role' => ['required', Rule::in(['owner', 'member'])], 'version' => ['required', 'integer']]);
        $model = $this->channels->changeRole($request->user(), $channel, $user, $data['role'], (int) $data['version']);

        return response()->json(['data' => ['version' => $model->version]]);
    }

    public function removeMember(Request $request, int $channel, int $user): JsonResponse
    {
        $data = $request->validate(['version' => ['required', 'integer']]);
        $this->channels->removeMember($request->user(), $channel, $user, (int) $data['version']);

        return response()->json(null, 204);
    }

    public function privacy(Request $request, int $channel): JsonResponse
    {
        $data = $request->validate([
            'privacy' => ['required', Rule::in(['private', 'public'])],
            'reason' => ['required', 'string', 'max:500'],
            'version' => ['required', 'integer'],
        ]);
        $model = $this->channels->changePrivacy($request->user(), $channel, $data['privacy'], $data['reason'], (int) $data['version']);

        return response()->json(['data' => ['version' => $model->version, 'privacy' => $model->privacy]]);
    }

    private function present(Channel $c, ?string $role): array
    {
        return ['id' => $c->id, 'name' => $c->name, 'purpose' => $c->purpose, 'type' => $c->type, 'privacy' => $c->privacy,
            'status' => $c->status, 'owner_id' => $c->owner_id, 'version' => $c->version, 'my_role' => $role];
    }
}
