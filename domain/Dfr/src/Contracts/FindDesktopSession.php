<?php

declare(strict_types=1);

namespace Domain\Dfr\Contracts;

/**
 * Finds the ID that the Claude desktop app gives to a Claude Code session.
 */
interface FindDesktopSession
{
    /**
     * @return ?string The ID in the app, like "local_298cf282-...". Null when the app does not know the session.
     */
    public function __invoke(string $session): ?string;
}
