<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

use Domain\Dfr\Data\TablePage;

/**
 * Reads the head row and the rows of one page from a table file.
 * It reads one row at a time, so the memory stays small for a file of any size.
 * It reads to the end of the file to count the rows.
 */
class ReadTablePage
{
    public function __construct(
        private ReadTableRows $readTableRows,
    ) {}

    /**
     * @param  int  $page  The first page is 1.
     */
    public function __invoke(string $path, int $page, int $pageSize): TablePage
    {
        $page = max(1, $page);
        $skip = ($page - 1) * $pageSize;
        $rows = ($this->readTableRows)($path);
        $head = $rows->valid() ? $rows->current() : [];
        $rows->next();

        // ponytail: a page far into the file reads all rows before it. Keep an index of row offsets if this gets slow.
        for ($i = 0; $i < $skip && $rows->valid(); $i++) {
            $rows->next();
        }

        $pageRows = [];

        while (count($pageRows) < $pageSize && $rows->valid()) {
            $pageRows[] = $rows->current();
            $rows->next();
        }

        // ponytail: each render reads the full file to count the rows. Keep the count per file and its time of change if a large file gets slow.
        $totalRows = $skip + count($pageRows);

        for (; $rows->valid(); $rows->next()) {
            $totalRows++;
        }

        return new TablePage($head, $pageRows, $page, $pageSize, $skip + 1, $totalRows);
    }
}
