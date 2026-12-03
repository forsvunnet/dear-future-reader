<?php

declare(strict_types=1);

namespace Domain\Dfr\Data;

/**
 * The content of a file as `read:all` shows it.
 */
readonly class CompactedContent
{
    /**
     * @param  bool  $compacted  True when the text shows only part of the file.
     */
    public function __construct(
        public string $text,
        public bool $compacted,
    ) {}
}
