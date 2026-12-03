<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

use Domain\Dfr\Contracts\RevealFile;
use Symfony\Component\Process\Process;

/**
 * Shows a file in Finder with the open command of macOS. Finder opens the folder and selects the file.
 */
class RevealFileInFinder implements RevealFile
{
    // ponytail: macOS only. On Linux, open the folder of the file with xdg-open in a second implementation.
    public function __invoke(string $path): void
    {
        (new Process(['open', '-R', '--', $path]))->run();
    }
}
