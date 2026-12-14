<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

use Domain\Dfr\Contracts\SearchByMeaning;
use Domain\Dfr\Data\MeaningMatch;
use Domain\Dfr\Enums\MeaningSource;
use RuntimeException;

/**
 * Searches the QMD index of the things and the shared facts with `qmd query`.
 */
class SearchByMeaningWithQmd implements SearchByMeaning
{
    public function __construct(
        private RunQmd $runQmd,
    ) {}

    public function __invoke(string $text): array
    {
        // The rerank makes the query take about ten seconds, but without it the score is only 1 divided by the rank.
        // The index of dfr holds only the collections "things" and "facts", so the query needs no collection filter.
        $results = json_decode(($this->runQmd)(['query', $text, '--format', 'json', '-n', '20']), true);

        if (! is_array($results)) {
            throw new RuntimeException('qmd gave no JSON.');
        }

        $matches = [];

        foreach ($results as $result) {
            $file = data_get($result, 'file');
            $line = data_get($result, 'line');
            $snippet = data_get($result, 'snippet');
            $score = data_get($result, 'score');

            $match = is_string($file) ? $this->sourceOf($file) : null;

            if ($match === null) {
                continue;
            }

            $matches[] = new MeaningMatch($match[0], $match[1], $match[2], is_int($line) ? $line : 1, is_string($snippet) ? $this->snippetText($snippet) : '', is_int($score) || is_float($score) ? (float) $score : 0.0);
        }

        return $matches;
    }

    /**
     * The source, the owner and the filename of a qmd file, like qmd://things/abc/research/facts.md?index=dfr or qmd://facts/sap.md?index=dfr.
     *
     * @return array{MeaningSource, string, string}|null
     */
    private function sourceOf(string $file): ?array
    {
        if (preg_match('#^qmd://things/([^/]+)/([^?]+)#', $file, $parts) === 1) {
            return [MeaningSource::Thing, $parts[1], $parts[2]];
        }

        if (preg_match('#^qmd://facts/(([^/?]+)\.md)#', $file, $parts) === 1) {
            return [MeaningSource::Fact, $parts[2], $parts[1]];
        }

        return null;
    }

    /**
     * The snippet without its first line, which is like "@@ -1,4 @@ (0 before, 1 after)".
     */
    private function snippetText(string $snippet): string
    {
        return trim(preg_replace('/^@@ [^\n]*\n?/', '', $snippet) ?? $snippet);
    }
}
