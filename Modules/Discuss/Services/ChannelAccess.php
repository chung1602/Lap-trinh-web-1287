<?php

namespace Modules\Discuss\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Modules\Discuss\Models\Channel;
use Modules\Discuss\Models\Member;
use Modules\Discuss\Models\Message;

/**
 * Nơi duy nhất quyết định ai đọc được gì (DSC-RQ-CORE-01, G0-01/02).
 * KHÔNG dùng Gate/Policy cho nội dung kênh: Gate::before sẽ cho Super Admin đọc kênh riêng.
 * Gọi lại ở thời điểm đọc, không cache kết quả qua request hoặc job.
 */
class ChannelAccess
{
    /**
     * $lock: đọc có khóa trong transaction ghi. Đọc thường trên MySQL (REPEATABLE READ)
     * có thể trả ảnh chụp cũ, khiến người vừa bị xóa vẫn được coi là thành viên.
     */
    public function activeMember(int $channelId, int $userId, bool $lock = false): ?Member
    {
        return Member::where('channel_id', $channelId)->where('user_id', $userId)->whereNull('removed_at')
            ->when($lock, fn ($q) => $q->lockForUpdate())->first();
    }

    /** 404 khi không được biết kênh tồn tại. $lock dùng trong transaction ghi. */
    public function visibleChannel(User $user, int $channelId, bool $lock = false): Channel
    {
        $channel = Channel::whereKey($channelId)->when($lock, fn ($q) => $q->lockForUpdate())->first();
        abort_unless($channel && $user->can('access Discuss'), 404);
        abort_unless($channel->privacy === 'public' || $this->activeMember($channel->id, $user->id, $lock), 404);

        return $channel;
    }

    /** Thao tác ghi: kênh công khai vẫn phải tham gia trước (403). */
    public function requireMember(User $user, Channel $channel): Member
    {
        $member = $this->activeMember($channel->id, $user->id, true);
        abort_unless($member, 403, 'Bạn cần tham gia kênh trước.');

        return $member;
    }

    public function requireOwner(User $user, Channel $channel): void
    {
        abort_unless($this->requireMember($user, $channel)->role === 'owner', 403, 'Chỉ chủ kênh được thực hiện.');
    }

    /** Query tin mà người dùng được đọc trong kênh đã qua visibleChannel(). */
    public function visibleMessages(User $user, Channel $channel, bool $lock = false): Builder
    {
        $query = Message::where('channel_id', $channel->id);
        if ($channel->privacy !== 'public') {
            $from = $this->activeMember($channel->id, $user->id, $lock)?->history_from_message_id;
            $query->when($from, fn ($q) => $q->where('id', '>', $from));
        }

        return $query;
    }

    /** @return array{0: Channel, 1: Message} */
    public function visibleMessage(User $user, int $messageId, bool $lock = false): array
    {
        $channelId = Message::whereKey($messageId)->value('channel_id');
        abort_unless($channelId, 404);
        // Luôn khóa kênh trước, tin sau để tránh deadlock.
        $channel = $this->visibleChannel($user, (int) $channelId, $lock);
        $message = $this->visibleMessages($user, $channel, $lock)->whereKey($messageId)
            ->when($lock, fn ($q) => $q->lockForUpdate())->first();
        abort_unless($message, 404);

        return [$channel, $message];
    }
}
