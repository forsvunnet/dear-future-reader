<?php

declare(strict_types=1);

namespace Domain\Dfr\Data;

/**
 * A shared fact that matches the search, with the lines that contain one or more of the words.
 */
readonly class FactSearchResult
{
    /**
     * @param  list<SearchMatch>  $matches
     */
    public function __construct(
        public string $name,
        public ?string $heading,
        public array $matches,
    ) {}
}
