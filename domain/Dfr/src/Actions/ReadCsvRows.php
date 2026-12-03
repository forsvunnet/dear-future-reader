<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

use Generator;
use RuntimeException;

/**
 * Reads the rows of a CSV file one at a time, so the memory stays small for a file of any size.
 * A cell in quotes can hold a comma, a quote or a line break. Empty lines are skipped.
 */
class ReadCsvRows
{
    /**
     * @return Generator<int, list<string>>
     */
    public function __invoke(string $path): Generator
    {
        $handle = @fopen($path, 'r');

        if ($handle === false) {
            throw new RuntimeException("Cannot open $path to read the CSV.");
        }

        try {
            // An empty escape character gives the quoting of RFC 4180.
            while (($row = fgetcsv($handle, null, ',', '"', '')) !== false) {
                if ($row === [null]) {
                    continue;
                }

                yield array_map(fn (?string $cell) => (string) $cell, $row);
            }
        } finally {
            fclose($handle);
        }
    }
}
