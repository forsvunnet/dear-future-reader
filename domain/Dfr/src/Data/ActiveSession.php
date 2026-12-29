<?php

declare(strict_types=1);

namespace Domain\Dfr\Data;

use Domain\Dfr\Enums\SessionMark;

/**
 * A Claude Code session that the person works with now.
 */
readonly class ActiveSession
{
    /**
     * @param  string  $id  The Claude Code session ID.
     * @param  string  $desktopId  The ID in the Claude desktop app, like "local_298cf282-...".
     * @param  string  $project  The path of the folder where the session started.
     * @param  int  $lastUpdated  A Unix time.
     * @param  ?string  $question  What the person must decide or do. Null when the mark is not Decision.
     */
    public function __construct(
        public string $id,
        public string $desktopId,
        public string $title,
        public string $project,
        public int $lastUpdated,
        public SessionMark $mark,
        public ?string $question,
    ) {}
}
