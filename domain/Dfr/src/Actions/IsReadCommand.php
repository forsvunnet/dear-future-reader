<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

/**
 * Tells if a dfr command only shows data, and changes nothing.
 */
class IsReadCommand
{
    public function __invoke(string $command): bool
    {
        return in_array($command, ['read', 'read:all', 'files', 'log', 'todo next'], true);
    }
}
