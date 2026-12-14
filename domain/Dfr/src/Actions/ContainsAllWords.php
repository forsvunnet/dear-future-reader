<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

/**
 * Checks that a lowercase text contains each of the words.
 */
class ContainsAllWords
{
    /**
     * @param  list<string>  $words
     */
    public function __invoke(string $haystack, array $words): bool
    {
        foreach ($words as $word) {
            if (! str_contains($haystack, $word)) {
                return false;
            }
        }

        return true;
    }
}
