<?php

declare(strict_types=1);

namespace Domain\Dfr\Commands;

use Domain\Dfr\Actions\CompactFile;
use Domain\Dfr\Actions\EncodeJson;
use Domain\Dfr\Actions\FirstHeading;
use Domain\Dfr\Actions\ListThings;
use Domain\Dfr\Actions\NextTodoItem;
use Domain\Dfr\Actions\OrderedFiles;
use Domain\Dfr\Actions\ReadFacts;
use Domain\Dfr\Actions\ReadThing;
use Domain\Dfr\Actions\RunOnThing;
use Domain\Dfr\Actions\SplitFrontmatter;
use Domain\Dfr\Actions\ThingProjects;
use Domain\Dfr\Data\Thing;
use Illuminate\Console\Command;
use Symfony\Component\Console\Output\OutputInterface;

class ReadAllCommand extends Command
{
    protected $signature = 'dfr:read:all {id}
        {--fm : Show only the frontmatter}
        {--frontmatter : Same as --fm}
        {--json : Show the files as JSON, with the frontmatter and the body apart}';

    protected $description = 'Show the content of all files, in order.';

    public function __construct(
        private RunOnThing $runOnThing,
        private OrderedFiles $orderedFiles,
        private SplitFrontmatter $splitFrontmatter,
        private EncodeJson $encodeJson,
        private ThingProjects $thingProjects,
        private CompactFile $compactFile,
        private FirstHeading $firstHeading,
        private ReadThing $readThing,
        private ListThings $listThings,
        private NextTodoItem $nextTodoItem,
        private ReadFacts $readFacts,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        return ($this->runOnThing)($this, $this->argument('id'), function (Thing $thing) {
            $onlyFrontmatter = $this->option('fm') || $this->option('frontmatter');
            $sections = [];
            $files = [];
            $anyCompacted = false;
            $folders = [];

            foreach (($this->orderedFiles)($thing) as $fileName) {
                $content = (string) file_get_contents("$thing->folder/$fileName");
                $document = ($this->splitFrontmatter)($content);

                $files[] = $onlyFrontmatter
                    ? ['file' => $fileName, 'frontmatter' => $document->frontmatter]
                    : ['file' => $fileName, 'frontmatter' => $document->frontmatter, 'body' => $document->body];

                // A file in a folder shows as one line in the list of its folder, at the place of the first file of the folder.
                if (! $onlyFrontmatter && str_contains($fileName, '/')) {
                    $folder = dirname($fileName).'/';
                    $heading = ($this->firstHeading)($content);
                    $folders[$folder] ??= count($sections);
                    $sections[$folders[$folder]] = ($sections[$folders[$folder]] ?? "==> $folder (folder) <==\n")
                        .$fileName.($heading === null ? '' : ": $heading")."\n";

                    continue;
                }

                $header = $fileName;

                if ($onlyFrontmatter) {
                    $content = $document->frontmatter ?? '';
                } else {
                    $compacted = ($this->compactFile)($thing, $fileName);
                    $content = $compacted->text;
                    $header .= $compacted->compacted ? ' (compacted)' : '';
                    $anyCompacted = $anyCompacted || $compacted->compacted;
                }

                // The "==> name <==" header is the same as the header of `head` and `tail` with many files.
                $sections[] = "==> $header <==\n".($content === '' ? '' : rtrim($content, "\n")."\n");
            }

            if ($this->option('json')) {
                $this->output->writeln(($this->encodeJson)($files), OutputInterface::OUTPUT_RAW);

                return 0;
            }

            $facts = null;

            if (! $onlyFrontmatter) {
                $parentGoal = $this->parentGoal($thing);
                $facts = $this->facts($thing);
                $children = $this->children($thing);
                $sections = [
                    ...($parentGoal === null ? [] : [$parentGoal]),
                    ...$sections,
                    ...($facts === null ? [] : [$facts]),
                    ...($children === null ? [] : [$children]),
                ];
            }

            $text = '';
            $projects = ($this->thingProjects)($thing);

            if ($projects !== []) {
                $text .= 'Projects: '.implode(', ', $projects)."\n\n";
            }

            if ($anyCompacted) {
                // One note for all cut files, so the instruction does not repeat for each file.
                $text .= "(compacted) marks a cut file. Run `dfr $thing->id read FILE` to see all of it.\n\n";
            }

            if ($folders !== []) {
                $text .= "A folder shows only its files. Run `dfr $thing->id read FOLDER/` to see all of them.\n\n";
            }

            if ($facts !== null) {
                $text .= "A shared fact shows only its name. Run `dfr fact:read NAME` to see it.\n\n";
            }

            $text .= implode("\n", $sections);

            // A new session reads all of the output. Above 20 KB, about 5,000 tokens, it fills the context too fast.
            if (strlen($text) > 20 * 1024) {
                $text .= "\n(This output is ".round(strlen($text) / 1024).' KB. A new session reads all of it. Move the files of a step into a folder, or split the thing. See the dfr skill.)'."\n";
            }

            $this->output->write($text, false, OutputInterface::OUTPUT_RAW);

            return 0;
        });
    }

    /**
     * The goal.md of the parent, so that a child knows the goal of the whole work.
     */
    public function parentGoal(Thing $thing): ?string
    {
        $parent = $thing->parent === null ? null : ($this->readThing)($thing->parent);

        if ($parent === null || ! is_file("$parent->folder/goal.md")) {
            return null;
        }

        // ponytail: a cut parent goal shows "(compacted)", and the reader runs `dfr PARENT_ID read goal.md` for all of it.
        $compacted = ($this->compactFile)($parent, 'goal.md');

        return "==> goal.md of the parent $parent->id".($compacted->compacted ? ' (compacted)' : '')." <==\n"
            .($compacted->text === '' ? '' : rtrim($compacted->text, "\n")."\n");
    }

    /**
     * One line for each child: the ID, the name and the next todo item. The files of the children are not shown.
     */
    public function children(Thing $thing): ?string
    {
        $lines = [];

        foreach (($this->listThings)() as $other) {
            if ($other->parent !== $thing->id) {
                continue;
            }

            $next = ($this->nextTodoItem)($other);
            $lines[] = "$other->id $other->name".($next === null ? '' : ": $next")."\n";
        }

        return $lines === [] ? null : "==> children <==\n".implode('', $lines);
    }

    /**
     * One line for each shared fact with one or more of the tags of the thing: the name and the first heading.
     */
    public function facts(Thing $thing): ?string
    {
        $lines = [];

        foreach (($this->readFacts)() as $fact) {
            if (array_intersect($fact->tags, $thing->tags) !== []) {
                $lines[] = $fact->name.($fact->heading === null ? '' : ": $fact->heading")."\n";
            }
        }

        return $lines === [] ? null : '==> shared facts for the tags '.implode(', ', $thing->tags)." <==\n".implode('', $lines);
    }
}
