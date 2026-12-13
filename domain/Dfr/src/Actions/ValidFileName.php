<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

/**
 * Checks that a name can be a context file: a name, or a folder and a name, like "plan/plan.md".
 * No part can be empty or start with ".".
 * ponytail: one folder level only. For deeper folders, allow more parts here and in OrderedFiles.
 */
class ValidFileName
{
    public function __invoke(string $name): bool
    {
        $parts = explode('/', $name);

        if (count($parts) > 2) {
            return false;
        }

        foreach ($parts as $part) {
            if ($part === '' || str_starts_with($part, '.') || str_contains($part, '\\') || str_contains($part, "\0")) {
                return false;
            }
        }

        return true;
    }
}
