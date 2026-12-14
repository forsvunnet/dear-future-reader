<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

/**
 * Splits a search text into its words, in lowercase, each word once.
 */
class SplitSearchWords
{
    /**
     * @return list<string>
     */
    public function __invoke(string $text): array
    {
        return array_values(array_unique(preg_split('/\s+/u', mb_strtolower(trim($text)), -1, PREG_SPLIT_NO_EMPTY) ?: []));
    }
}
