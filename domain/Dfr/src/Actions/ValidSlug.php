<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

/**
 * Checks a tag or the name of a fact: lowercase letters, digits and "-", like "sap" or "sap-gift-cards".
 * The name of a fact becomes part of a path, so it must not contain "/" or "..".
 */
class ValidSlug
{
    public function __invoke(string $slug): bool
    {
        return preg_match('/^[a-z0-9][a-z0-9-]*$/', $slug) === 1;
    }
}
