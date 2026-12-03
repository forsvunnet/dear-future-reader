<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

/**
 * Finds the parent thing ID in a prompt with the words "dfr parent ID" anywhere, like the brief of a side session.
 */
class FindParentIdInPrompt
{
    public function __invoke(string $prompt): ?string
    {
        // The characters are the ones MakeId uses.
        if (preg_match('/\bdfr\s+parent\s+([2-9a-hjkmnp-z]{3,})\b/i', $prompt, $match) !== 1) {
            return null;
        }

        return strtolower($match[1]);
    }
}
