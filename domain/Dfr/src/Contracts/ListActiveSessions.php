<?php

declare(strict_types=1);

namespace Domain\Dfr\Contracts;

use Domain\Dfr\Data\ActiveSession;

/**
 * Lists the Claude Code sessions that were active in the last 7 days and are not archived.
 */
interface ListActiveSessions
{
    /**
     * @return list<ActiveSession> The session that was updated last is first.
     */
    public function __invoke(): array;
}
