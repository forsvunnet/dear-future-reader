<?php

declare(strict_types=1);

namespace Domain\Dfr\Data;

/**
 * A shared fact: a Markdown file in the facts folder, with its tags in the frontmatter.
 */
readonly class Fact
{
    /**
     * @param  string  $name  The filename without ".md".
     * @param  list<string>  $tags
     * @param  ?string  $heading  The first "# " heading.
     */
    public function __construct(
        public string $name,
        public string $path,
        public array $tags,
        public ?string $heading,
    ) {}
}
