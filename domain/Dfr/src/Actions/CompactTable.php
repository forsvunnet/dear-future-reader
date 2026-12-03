<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

use Domain\Dfr\Data\CompactedContent;
use RuntimeException;

/**
 * Shows the first 5 rows of a table file as CSV. A note at the top gives the number of rows when the file has more.
 */
class CompactTable
{
    public function __construct(
        private ReadTableRows $readTableRows,
        private TableToCsv $tableToCsv,
    ) {}

    public function __invoke(string $path): CompactedContent
    {
        $rows = [];
        $count = 0;

        try {
            // All rows are read to count them, but only the first 5 stay in memory.
            foreach (($this->readTableRows)($path) as $row) {
                if (++$count <= 5) {
                    $rows[] = $row;
                }
            }
        } catch (RuntimeException $exception) {
            return new CompactedContent("(Cannot read the table: {$exception->getMessage()})", true);
        }

        $csv = ($this->tableToCsv)($rows);

        if ($count <= 5) {
            return new CompactedContent($csv, false);
        }

        return new CompactedContent("($count rows, the first 5 shown.)\n$csv", true);
    }
}
