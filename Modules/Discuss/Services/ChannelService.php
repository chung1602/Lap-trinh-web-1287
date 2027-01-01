<?php

namespace Modules\Discuss\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Discuss\Events\MembershipChanged;
use Modules\Discuss\Models\Channel;
use Modules\Discuss\Models\ChannelEvent;
use Modules\Discuss\Models\Member;
use Modules\Discuss\Models\Message;

/** DSC-MF-01. Mọi thay đổi: khóa dòng kênh, so version, ghi event, tăng version. */
class ChannelService
{
    public function __construct(private ChannelAccess $access) {}

    public function create(User $owner, array $data): Channel
    {
        $ids = array_values(array_diff(array_unique(array_map('intval', $data['member_ids'] ?? [])), [$owner->id]));
        $invalid = array_values(array_diff($ids, $this->eligibleIds($ids)));
        if ($invalid) {
            // Không tạo kênh một phần.
            throw ValidationException::withMessages(['member_ids' => 'Người được mời không hợp lệ: '.implode(', ', $invalid)]);
        }

        return DB::transaction(function () use ($owner, $data, $ids) {
            $channel = Channel::create([
                'name' => $data['name'], 'purpose' => $data['purpose'], 'privacy' => $data['privacy'],
                'type' => $data['type'] ?? 'channel', 'owner_id' => $owner->id, 'status' => 'active', 'version' => 1,
            ]);
            $this->record($channel, $owner, 'channel_created', null, null, ['privacy' => $channel->privacy]);
            $this->addRow($channel, $owner->id, 'owner');
            foreach ($ids as $id) {
                $this->addRow($channel, $id, 'member');
                $this->record($channel, $owner, 'member_added', $id);
                event(new MembershipChanged($channel->id, $id, $owner->id, 'added'));
            }

            return $channel;
        });
    }

    public function addMember(User $actor, int $channelId, int $userId): Channel
    {
        return DB::transaction(function () use ($actor, $channelId, $userId) {
            $channel = $this->access->visibleChannel($actor, $channelId, true);
            $this->access->requireOwner($actor, $channel);
            if (! $this->eligibleIds([$userId])) {
                throw ValidationException::withMessages(['user_id' => 'Người được mời không hợp lệ.']);
            }
            if ($this->access->activeMember($channel->id, $userId)) {
                throw ValidationException::withMessages(['user_id' => 'Người này đã là thành viên.']);
            }
            $this->addRow($channel, $userId, 'member');
            $this->record($channel, $actor, 'member_added', $userId);
            event(new MembershipChanged($channel->id, $userId, $actor->id, 'added'));

            return $this->bump($channel);
        });
    }

    /** Tự tham gia kênh công khai (G0-01: thao tác rõ ràng). Gọi lặp không đổi gì. */
    public function join(User $user, int $channelId): Channel
    {
        return DB::transaction(function () use ($user, $channelId) {
            $channel = $this->access->visibleChannel($user, $channelId, true);
            if ($this->access->activeMember($channel->id, $user->id)) {
                return $channel;
            }
            abort_unless($channel->privacy === 'public', 403);
            abort_if($channel->status === 'archived', 409, 'Kênh đã lưu trữ.');
            $this->addRow($channel, $user->id, 'member');
            $this->record($channel, $user, 'member_joined', $user->id);
            event(new MembershipChanged($channel->id, $user->id, $user->id, 'joined'));

            return $this->bump($channel);
        });
    }

    public function removeMember(User $actor, int $channelId, int $userId, int $version): void
    {
        DB::transaction(function () use ($actor, $channelId, $userId, $version) {
            $channel = $this->access->visibleChannel($actor, $channelId, true);
            $this->access->requireOwner($actor, $channel);
            $this->checkVersion($channel, $version);
            $member = $this->access->activeMember($channel->id, $userId);
            abort_unless($member, 404);
            if ($member->role === 'owner') {
                throw ValidationException::withMessages(['user_id' => 'Chuyển quyền chủ kênh trước khi xóa.']);
            }
            $member->update(['removed_at' => now()]);
            $this->record($channel, $actor, 'member_removed', $userId);
            event(new MembershipChanged($channel->id, $userId, $actor->id, 'removed'));
            $this->bump($channel);
        });
    }

    /** Chỉ có hai vai trò: gán "owner" nghĩa là chuyển quyền chủ kênh. */
    public function changeRole(User $actor, int $channelId, int $userId, string $role, int $version): Channel
    {
        return DB::transaction(function () use ($actor, $channelId, $userId, $role, $version) {
            $channel = $this->access->visibleChannel($actor, $channelId, true);
            $this->access->requireOwner($actor, $channel);
            $this->checkVersion($channel, $version);
            $target = $this->access->activeMember($channel->id, $userId);
            abort_unless($target, 404);
            if ($role !== 'owner' || $target->role === 'owner') {
                throw ValidationException::withMessages(['role' => 'Chỉ hỗ trợ chuyển quyền chủ kênh cho một thành viên khác.']);
            }
            $this->access->activeMember($channel->id, $actor->id)->update(['role' => 'member']);
            $target->update(['role' => 'owner']);
            $channel->owner_id = $userId;
            $this->record($channel, $actor, 'owner_transferred', $userId, ['owner_id' => $actor->id], ['owner_id' => $userId]);
            event(new MembershipChanged($channel->id, $userId, $actor->id, 'role_changed'));

            return $this->bump($channel);
        });
    }

    public function changePrivacy(User $actor, int $channelId, string $privacy, string $reason, int $version): Channel
    {
        return DB::transaction(function () use ($actor, $channelId, $privacy, $reason, $version) {
            $channel = $this->access->visibleChannel($actor, $channelId, true);
            $this->access->requireOwner($actor, $channel);
            $this->checkVersion($channel, $version);
            if ($channel->privacy === $privacy) {
                throw ValidationException::withMessages(['privacy' => 'Kênh đang ở phạm vi này.']);
            }
            $this->record($channel, $actor, 'privacy_changed', null,
                ['privacy' => $channel->privacy], ['privacy' => $privacy], $reason);
            $channel->privacy = $privacy;

            return $this->bump($channel);
        });
    }

    /** @return int[] Người dùng tồn tại và có quyền vào Discuss. */
    private function eligibleIds(array $ids): array
    {
        return User::whereKey($ids)->get()->filter(fn (User $u) => $u->can('access Discuss'))
            ->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    private function addRow(Channel $channel, int $userId, string $role): void
    {
        $member = Member::firstOrNew(['channel_id' => $channel->id, 'user_id' => $userId]);
        // Quay lại sau khi bị xóa: lịch sử cũ và khoảng vắng mặt không tự mở (G0-02).
        $from = $member->exists ? (int) Message::where('channel_id', $channel->id)->max('id') : null;
        $member->fill(['role' => $role, 'joined_at' => now(), 'removed_at' => null,
            'history_from_message_id' => $from ?: null, 'last_read_message_id' => null])->save();
    }

    private function checkVersion(Channel $channel, int $version): void
    {
        abort_unless($channel->version === $version, 409, 'Kênh đã thay đổi, hãy tải lại.');
    }

    private function bump(Channel $channel): Channel
    {
        $channel->version++;
        $channel->save();

        return $channel;
    }

    private function record(Channel $channel, User $actor, string $action, ?int $target = null,
        ?array $before = null, ?array $after = null, ?string $reason = null): void
    {
        ChannelEvent::create(['channel_id' => $channel->id, 'actor_id' => $actor->id, 'target_user_id' => $target,
            'action' => $action, 'before' => $before, 'after' => $after, 'reason' => $reason, 'created_at' => now()]);
    }
}
