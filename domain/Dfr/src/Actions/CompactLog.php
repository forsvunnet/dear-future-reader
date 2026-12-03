<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

use Domain\Dfr\Data\CompactedContent;

/**
 * Shows the last 5 lines of a log file, the most recent ones. A note at the top gives the number of lines when the file has more.
 */
class CompactLog
{
    public function __invoke(string $content): CompactedContent
    {
        $lines = explode("\n", rtrim($content, "\n"));
        $count = count($lines);

        if ($count <= 5) {
            return new CompactedContent($content, false);
        }

        return new CompactedContent("($count lines, the last 5 shown.)\n".implode("\n", array_slice($lines, -5))."\n", true);
    }
}
