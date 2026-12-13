<?php

declare(strict_types=1);

namespace Domain\Dfr\Commands;

use Domain\Dfr\Actions\ChangeThing;
use Domain\Dfr\Actions\RunOnThing;
use Domain\Dfr\Actions\ValidSlug;
use Domain\Dfr\Data\Thing;
use Illuminate\Console\Command;

class TagAddCommand extends Command
{
    protected $signature = 'dfr:tag:add {id} {tags* : The tags, like sap}';

    protected $description = 'Add tags to the thing. The tags pick the shared facts that read:all lists.';

    public function __construct(
        private RunOnThing $runOnThing,
        private ChangeThing $changeThing,
        private ValidSlug $validSlug,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        return ($this->runOnThing)($this, $this->argument('id'), function (Thing $thing) {
            $tags = array_map(strtolower(...), $this->argument('tags'));

            foreach ($tags as $tag) {
                if (! ($this->validSlug)($tag)) {
                    $this->output->getErrorStyle()->writeln("$tag is not a valid tag. Use lowercase letters, digits and \"-\".");

                    return 1;
                }
            }

            ($this->changeThing)($thing, function (Thing $current) use ($tags) {
                $changed = array_values(array_unique([...$current->tags, ...$tags]));

                if ($changed === $current->tags) {
                    return null;
                }

                return new Thing(
                    id: $current->id,
                    folder: $current->folder,
                    name: $current->name,
                    parent: $current->parent,
                    repository: $current->repository,
                    projects: $current->projects,
                    commits: $current->commits,
                    files: $current->files,
                    tags: $changed,
                );
            });

            return 0;
        });
    }
}
