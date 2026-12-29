<?php

declare(strict_types=1);

namespace Domain\Dfr\Contracts;

use Domain\Dfr\Data\DesktopSession;

/**
 * Finds a Claude Code session in the Claude desktop app.
 */
interface FindDesktopSession
{
    /**
     * @return ?DesktopSession Null when the app does not know the session.
     */
    public function __invoke(string $session): ?DesktopSession;
}
