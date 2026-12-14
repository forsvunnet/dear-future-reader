<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

use Domain\Dfr\ValueObjects\FactsRoot;
use Domain\Dfr\ValueObjects\ThingsRoot;
use RuntimeException;

/**
 * Adds the folder of the things and the folder of the shared facts to the QMD index, as the collections "things" and "facts".
 * It adds only the collections that the index does not have yet, so it also completes an older index.
 *
 * The mask "**" takes the context files of each thing and the files in its folders. qmd skips the dot folders, like .archive.
 */
class MakeQmdIndex
{
    public function __construct(
        private RunQmd $runQmd,
        private ReadQmdIndexStatus $readQmdIndexStatus,
        private ParseQmdStatus $parseQmdStatus,
        private ThingsRoot $thingsRoot,
        private FactsRoot $factsRoot,
    ) {}

    public function __invoke(): string
    {
        $collections = ($this->parseQmdStatus)(($this->readQmdIndexStatus)())->collections;
        $output = '';

        if (! in_array('things', $collections, true)) {
            $output .= ($this->runQmd)(['collection', 'add', $this->thingsRoot->path, '--name', 'things', '--mask', '**/*.{md,log}']);
        }

        if (! in_array('facts', $collections, true)) {
            // qmd needs the folder, and the first fact can come later.
            if (! is_dir($this->factsRoot->path) && ! @mkdir($this->factsRoot->path, 0777, true) && ! is_dir($this->factsRoot->path)) {
                throw new RuntimeException("Could not make the folder {$this->factsRoot->path}.");
            }

            $output .= ($this->runQmd)(['collection', 'add', $this->factsRoot->path, '--name', 'facts', '--mask', '*.md']);
        }

        return $output === '' ? 'The index has all collections.' : $output;
    }
}
