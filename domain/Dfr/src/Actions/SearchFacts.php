<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

use Domain\Dfr\Contracts\FindLines;
use Domain\Dfr\Data\Fact;
use Domain\Dfr\Data\FactSearchResult;
use Domain\Dfr\Data\SearchMatch;

/**
 * Finds the shared facts where each word of the text is in the file, the name or the tags, with case ignored.
 * The facts with the most matched lines come first.
 */
class SearchFacts
{
    public function __construct(
        private ReadFacts $readFacts,
        private FindLines $findLines,
        private SplitSearchWords $splitSearchWords,
        private ContainsAllWords $containsAllWords,
    ) {}

    /**
     * @return list<FactSearchResult>
     */
    public function __invoke(string $text): array
    {
        $words = ($this->splitSearchWords)($text);
        $facts = ($this->readFacts)();

        if ($words === [] || $facts === []) {
            return [];
        }

        $linesByPath = [];

        foreach (($this->findLines)(array_map(fn (Fact $fact) => $fact->path, $facts), $words) as $line) {
            $linesByPath[$line->path][] = new SearchMatch(basename($line->path), $line->line, $line->text);
        }

        $results = [];

        foreach ($facts as $fact) {
            $matches = $linesByPath[$fact->path] ?? [];
            $haystack = mb_strtolower($fact->name.' '.implode(' ', $fact->tags).' '.implode("\n", array_map(fn (SearchMatch $match) => $match->text, $matches)));

            if (($this->containsAllWords)($haystack, $words)) {
                $results[] = new FactSearchResult($fact->name, $fact->heading, $matches);
            }
        }

        usort($results, fn (FactSearchResult $a, FactSearchResult $b) => count($b->matches) <=> count($a->matches));

        return $results;
    }
}
