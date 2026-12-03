<?php

declare(strict_types=1);

namespace Domain\Dfr\Contracts;

/**
 * Shows a file in the file manager of the computer that runs the Web UI.
 */
interface RevealFile
{
    public function __invoke(string $path): void;
}
