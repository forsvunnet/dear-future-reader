<?php

declare(strict_types=1);

namespace Domain\Dfr\ValueObjects;

/**
 * The folder that holds the shared facts, one Markdown file for each fact.
 */
readonly class FactsRoot
{
    public function __construct(
        public string $path,
    ) {}

    public function file(string $name): string
    {
        return "$this->path/$name.md";
    }
}
