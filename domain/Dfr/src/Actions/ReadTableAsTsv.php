<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

/**
 * Reads a full table file as TSV. It reads one row at a time, so the rows are never all in memory.
 */
class ReadTableAsTsv
{
    public function __construct(
        private ReadTableRows $readTableRows,
        private TableToTsv $tableToTsv,
    ) {}

    public function __invoke(string $path): string
    {
        $tsv = '';

        foreach (($this->readTableRows)($path) as $row) {
            $tsv .= ($this->tableToTsv)([$row]);
        }

        return $tsv;
    }
}
