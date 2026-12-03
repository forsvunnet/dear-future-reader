<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

use Generator;
use InvalidArgumentException;

/**
 * Reads the rows of a table file one at a time. The type of the file picks the reader.
 */
class ReadTableRows
{
    public function __construct(
        private ReadCsvRows $readCsvRows,
        private ReadTsvRows $readTsvRows,
        private ReadXlsxRows $readXlsxRows,
    ) {}

    /**
     * @return Generator<int, list<string>>
     */
    public function __invoke(string $path): Generator
    {
        return match (pathinfo($path, PATHINFO_EXTENSION)) {
            'csv' => ($this->readCsvRows)($path),
            'tsv' => ($this->readTsvRows)($path),
            'xlsx' => ($this->readXlsxRows)($path),
            default => throw new InvalidArgumentException("$path is not a table file."),
        };
    }
}
