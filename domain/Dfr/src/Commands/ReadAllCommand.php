<?php

declare(strict_types=1);

namespace Domain\Dfr\Commands;

use Domain\Dfr\Actions\CompactFile;
use Domain\Dfr\Actions\EncodeJson;
use Domain\Dfr\Actions\OrderedFiles;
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

            foreach (($this->orderedFiles)($thing) as $fileName) {
                $content = (string) file_get_contents("$thing->folder/$fileName");
                $document = ($this->splitFrontmatter)($content);

                $files[] = $onlyFrontmatter
                    ? ['file' => $fileName, 'frontmatter' => $document->frontmatter]
                    : ['file' => $fileName, 'frontmatter' => $document->frontmatter, 'body' => $document->body];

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

            $projects = ($this->thingProjects)($thing);

            if ($projects !== []) {
                $this->output->write('Projects: '.implode(', ', $projects)."\n\n", false, OutputInterface::OUTPUT_RAW);
            }

            if ($anyCompacted) {
                // One note for all cut files, so the instruction does not repeat for each file.
                $this->output->write("(compacted) marks a cut file. Run `dfr $thing->id read FILE` to see all of it.\n\n", false, OutputInterface::OUTPUT_RAW);
            }

            $this->output->write(implode("\n", $sections), false, OutputInterface::OUTPUT_RAW);

            return 0;
        });
    }
}
