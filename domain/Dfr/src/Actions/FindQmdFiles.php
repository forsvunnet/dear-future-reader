<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

use Domain\Dfr\ValueObjects\FactsRoot;
use Domain\Dfr\ValueObjects\ThingsRoot;

/**
 * Finds the files that the QMD index takes: the .md and .log files in the folder of each thing and in its folders, and the shared facts. This is the mask of MakeQmdIndex.
 */
class FindQmdFiles
{
    public function __construct(
        private ThingsRoot $thingsRoot,
        private FactsRoot $factsRoot,
    ) {}

    /**
     * @return list<string> The full paths.
     */
    public function __invoke(): array
    {
        $files = [];

        // The context files of a thing, and the files in its folders. glob skips the dot folders, like .archive.
        foreach (['/*/*.md', '/*/*.log', '/*/*/*.md', '/*/*/*.log'] as $pattern) {
            $files = [...$files, ...(glob($this->thingsRoot->path.$pattern) ?: [])];
        }

        return [...$files, ...(glob($this->factsRoot->path.'/*.md') ?: [])];
    }
}
