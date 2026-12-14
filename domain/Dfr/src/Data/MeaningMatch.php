<?php

declare(strict_types=1);

namespace Domain\Dfr\Data;

use Domain\Dfr\Enums\MeaningSource;

/**
 * A file that the search by meaning finds, with the part of the file that matches best.
 */
readonly class MeaningMatch
{
    /**
     * @param  string  $owner  The ID of the thing, or the name of the shared fact.
     * @param  string  $file  The filename in the thing, or the filename of the fact.
     * @param  int  $line  The first line of the part, from 1.
     * @param  float  $score  How well the part fits the search text, from 0 to 1.
     */
    public function __construct(
        public MeaningSource $source,
        public string $owner,
        public string $file,
        public int $line,
        public string $text,
        public float $score,
    ) {}
}
