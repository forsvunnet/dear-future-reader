<?php

declare(strict_types=1);

namespace Domain\Dfr\Data;

use Domain\Dfr\Enums\DesktopSessionStatus;

/**
 * A Claude Code session as the Claude desktop app knows it.
 */
readonly class DesktopSession
{
    /**
     * @param  string  $id  The ID in the app, like "local_298cf282-...".
     */
    public function __construct(
        public string $id,
        public DesktopSessionStatus $status,
    ) {}
}
