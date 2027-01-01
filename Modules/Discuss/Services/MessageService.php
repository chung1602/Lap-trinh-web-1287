<?php

namespace Modules\Discuss\Services;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Discuss\Events\MessageChanged;
use Modules\Discuss\Models\Message;
use Modules\Discuss\Models\MessageRevision;

/** DSC-MF-02 / RQ-CORE-02. */
class MessageService
{
    public function __construct(private ChannelAccess $access) {}

    /** @return array{0: Message, 1: bool} tin và cờ "vừa tạo mới" */
    public function send(User $user, int $channelId, string $requestKey, string $body, ?int $replyTo): array
    {
        $hash = hash('sha256', json_encode([$channelId, $replyTo, $body], JSON_THROW_ON_ERROR));
        $attempt = function () use ($user, $channelId, $requestKey, $body, $replyTo, $hash) {
            $channel = $this->access->visibleChannel($user, $channelId, true);
            $this->access->requireMember($user, $channel);

            $old = Message::where('sender_id', $user->id)->where('request_key', $requestKey)->first();
            if ($old) {
                abort_unless($old->request_hash === $hash, 409, 'Mã yêu cầu đã dùng cho nội dung khác.');
                abort_unless($this->access->visibleMessages($user, $channel)->whereKey($old->id)->exists(), 404);

                return [$old, false];
            }
            abort_if($channel->status === 'archived', 409, 'Kênh đã lưu trữ, không nhận tin mới.');

            $parent = null;
            if ($replyTo !== null) {
                $parent = $this->access->visibleMessages($user, $channel)->whereKey($replyTo)->first();
                if (! $parent) {
                    throw ValidationException::withMessages(['reply_to_id' => 'Không trả lời được tin này.']);
                }
            }
            $message = Message::create([
                'channel_id' => $channel->id, 'sender_id' => $user->id, 'body' => $body,
                'reply_to_id' => $parent?->id, 'thread_root_id' => $parent ? ($parent->thread_root_id ?? $parent->id) : null,
                'request_key' => $requestKey, 'request_hash' => $hash, 'version' => 1,
            ]);
            event(new MessageChanged($message->id, $channel->id, 1, 'sent'));

            return [$message, true];
        };

        try {
            return DB::transaction($attempt);
        } catch (UniqueConstraintViolationException) {
            // Request đồng thời cùng mã đã thắng: đọc lại trong transaction mới.
            return DB::transaction($attempt);
        }
    }

    public function edit(User $user, int $messageId, string $body, int $version): Message
    {
        return DB::transaction(function () use ($user, $messageId, $body, $version) {
            [$channel, $message] = $this->access->visibleMessage($user, $messageId, true);
            $this->access->requireMember($user, $channel);
            abort_unless($message->sender_id === $user->id, 403, 'Chỉ tác giả được sửa.');
            $this->checkChangeable($message, $version);
            abort_if($channel->status === 'archived', 409, 'Kênh đã lưu trữ.');
            $this->revise($message, $user, 'edit');
            $message->update(['body' => $body, 'version' => $version + 1, 'edited_at' => now()]);
            event(new MessageChanged($message->id, $channel->id, $message->version, 'edited'));

            return $message;
        });
    }

    public function recall(User $user, int $messageId, int $version): Message
    {
        return DB::transaction(function () use ($user, $messageId, $version) {
            [$channel, $message] = $this->access->visibleMessage($user, $messageId, true);
            $member = $this->access->requireMember($user, $channel);
            abort_unless($message->sender_id === $user->id || $member->role === 'owner', 403, 'Không có quyền thu hồi.');
            $this->checkChangeable($message, $version);
            $this->revise($message, $user, 'recall');
            $message->update(['version' => $version + 1, 'recalled_at' => now()]);
            event(new MessageChanged($message->id, $channel->id, $message->version, 'recalled'));

            return $message;
        });
    }

    public function markRead(User $user, int $channelId, int $messageId): void
    {
        DB::transaction(function () use ($user, $channelId, $messageId) {
            $channel = $this->access->visibleChannel($user, $channelId, true);
            $member = $this->access->requireMember($user, $channel);
            if (! $this->access->visibleMessages($user, $channel)->whereKey($messageId)->exists()) {
                throw ValidationException::withMessages(['message_id' => 'Tin không thuộc kênh.']);
            }
            // Mốc đã đọc chỉ tiến, không lùi.
            if ($messageId > (int) $member->last_read_message_id) {
                $member->update(['last_read_message_id' => $messageId]);
            }
        });
    }

    private function checkChangeable(Message $message, int $version): void
    {
        abort_unless($message->version === $version, 409, 'Tin đã thay đổi, hãy tải lại.');
        abort_if($message->recalled_at, 409, 'Tin đã thu hồi.');
    }

    private function revise(Message $message, User $actor, string $action): void
    {
        MessageRevision::create(['message_id' => $message->id, 'version' => $message->version, 'body' => $message->body,
            'actor_id' => $actor->id, 'action' => $action, 'created_at' => now()]);
    }
}
