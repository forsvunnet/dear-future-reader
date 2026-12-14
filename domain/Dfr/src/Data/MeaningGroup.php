<?php

declare(strict_types=1);

namespace Domain\Dfr\Data;

/**
 * The matches of the search by meaning in one thing or one shared fact.
 */
readonly class MeaningGroup
{
    /**
     * @param  string  $title  The name of the thing, or the first heading of the fact.
     * @param  string  $label  The ID of the thing, or "fact" and the name of the fact.
     * @param  list<MeaningMatch>  $matches
     */
    public function __construct(
        public string $url,
        public string $title,
        public string $label,
        public array $matches,
    ) {}
}
