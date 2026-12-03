<?php

declare(strict_types=1);

namespace Domain\Dfr\Data;

/**
 * One page of the rows of a table file, below the head row of the file.
 */
readonly class TablePage
{
    /**
     * @param  list<string>  $head  The cells of the first row of the file. Empty when the file has no rows.
     * @param  list<list<string>>  $rows
     * @param  int  $page  The number of the page. The first page is 1.
     * @param  int  $pageSize  The largest number of rows on a page.
     * @param  int  $firstRow  The number of the first row of the page. The first row below the head is 1.
     * @param  int  $totalRows  The number of rows in the file below the head row.
     */
    public function __construct(
        public array $head,
        public array $rows,
        public int $page,
        public int $pageSize,
        public int $firstRow,
        public int $totalRows,
    ) {}
}
