<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

/**
 * Finds the text of the first "# " heading of a Markdown file, after the frontmatter.
 */
class FirstHeading
{
    public function __construct(
        private SplitFrontmatter $splitFrontmatter,
    ) {}

    public function __invoke(string $content): ?string
    {
        $body = ($this->splitFrontmatter)($content)->body;

        return preg_match('/^# +(.+)$/m', $body, $match) === 1 ? trim($match[1]) : null;
    }
}
