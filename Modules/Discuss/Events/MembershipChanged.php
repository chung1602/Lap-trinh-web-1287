<?php

namespace Modules\Discuss\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** Phát sau khi commit. action: added | removed | joined | role_changed. */
class MembershipChanged implements ShouldDispatchAfterCommit
{
    public function __construct(
        public readonly int $channelId,
        public readonly int $userId,
        public readonly int $actorId,
        public readonly string $action,
    ) {}
}
