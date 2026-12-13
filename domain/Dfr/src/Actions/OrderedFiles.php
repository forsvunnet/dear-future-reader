<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

use Domain\Dfr\Data\Thing;

/**
 * Lists the context files of a thing in their order. A file in a folder has the name "folder/file".
 * Files that are on disk but not in the order come last, sorted by name.
 */
class OrderedFiles
{
    public function __construct(
        private ValidFileName $validFileName,
    ) {}

    /**
     * @return list<string>
     */
    public function __invoke(Thing $thing): array
    {
        $onDisk = [];

        foreach (scandir($thing->folder) ?: [] as $name) {
            if (! ($this->validFileName)($name)) {
                continue;
            }

            if (is_file("$thing->folder/$name")) {
                $onDisk[] = $name;

                continue;
            }

            if (! is_dir("$thing->folder/$name")) {
                continue;
            }

            foreach (scandir("$thing->folder/$name") ?: [] as $inFolder) {
                if (($this->validFileName)($inFolder) && is_file("$thing->folder/$name/$inFolder")) {
                    $onDisk[] = "$name/$inFolder";
                }
            }
        }

        return [
            ...array_intersect($thing->files, $onDisk),
            ...array_diff($onDisk, $thing->files),
        ];
    }
}
