<?php

namespace Modules\Discuss\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** Phát sau khi commit. action: sent | edited | recalled. Không mang nội dung tin. */
class MessageChanged implements ShouldDispatchAfterCommit
{
    public function __construct(
        public readonly int $messageId,
        public readonly int $channelId,
        public readonly int $version,
        public readonly string $action,
    ) {}
}
