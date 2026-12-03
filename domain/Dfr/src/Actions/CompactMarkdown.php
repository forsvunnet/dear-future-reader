<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

use Domain\Dfr\Data\CompactedContent;

/**
 * Shows the first 30 and the last 30 lines of a Markdown file longer than 60 lines, with a line between them that says how many lines it left out.
 */
class CompactMarkdown
{
    public function __invoke(string $content): CompactedContent
    {
        $lines = explode("\n", rtrim($content, "\n"));
        $count = count($lines);

        if ($count <= 60) {
            return new CompactedContent($content, false);
        }

        $leftOut = $count - 60;

        return new CompactedContent(
            implode("\n", array_slice($lines, 0, 30))."\n… ($leftOut lines left out)\n".implode("\n", array_slice($lines, -30))."\n",
            true,
        );
    }
}
