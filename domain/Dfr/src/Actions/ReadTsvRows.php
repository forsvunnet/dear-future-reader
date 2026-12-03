<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

use Generator;
use RuntimeException;

/**
 * Reads the rows of a TSV file one at a time, so the memory stays small for a file of any size.
 * TSV has no quotes: each line is a row, and a tab ends a cell. Empty lines are skipped.
 */
class ReadTsvRows
{
    /**
     * @return Generator<int, list<string>>
     */
    public function __invoke(string $path): Generator
    {
        $handle = @fopen($path, 'r');

        if ($handle === false) {
            throw new RuntimeException("Cannot open $path to read the TSV.");
        }

        try {
            while (($line = fgets($handle)) !== false) {
                $line = rtrim($line, "\r\n");

                if ($line === '') {
                    continue;
                }

                yield explode("\t", $line);
            }
        } finally {
            fclose($handle);
        }
    }
}
