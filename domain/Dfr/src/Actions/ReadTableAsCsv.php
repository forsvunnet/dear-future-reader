<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

/**
 * Reads a full table file as CSV. It reads one row at a time, so the rows are never all in memory.
 */
class ReadTableAsCsv
{
    public function __construct(
        private ReadTableRows $readTableRows,
        private TableToCsv $tableToCsv,
    ) {}

    public function __invoke(string $path): string
    {
        $csv = '';

        foreach (($this->readTableRows)($path) as $row) {
            $csv .= ($this->tableToCsv)([$row]);
        }

        return $csv;
    }
}
