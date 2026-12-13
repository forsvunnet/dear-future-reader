<?php

declare(strict_types=1);

namespace Domain\Dfr\Commands;

use Domain\Dfr\Actions\EncodeJson;
use Domain\Dfr\Actions\OrderedFiles;
use Domain\Dfr\Actions\RunOnThing;
use Domain\Dfr\Actions\SplitFrontmatter;
use Domain\Dfr\Actions\ValidFileName;
use Domain\Dfr\Data\Thing;
use Illuminate\Console\Command;
use Symfony\Component\Console\Output\OutputInterface;

class ReadCommand extends Command
{
    protected $signature = 'dfr:read {id} {file} {--json : Show the file as JSON, with the frontmatter and the body apart}';

    protected $description = 'Show one file, or all files of a folder when the name ends with "/".';

    public function __construct(
        private RunOnThing $runOnThing,
        private ValidFileName $validFileName,
        private SplitFrontmatter $splitFrontmatter,
        private EncodeJson $encodeJson,
        private OrderedFiles $orderedFiles,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        return ($this->runOnThing)($this, $this->argument('id'), function (Thing $thing) {
            $fileName = $this->argument('file');

            if (str_ends_with($fileName, '/')) {
                return $this->readFolder($thing, $fileName);
            }

            if (! ($this->validFileName)($fileName) || ! is_file("$thing->folder/$fileName")) {
                $this->output->getErrorStyle()->writeln("The thing has no file $fileName.");

                return 1;
            }

            $content = (string) file_get_contents("$thing->folder/$fileName");

            if (! $this->option('json')) {
                $this->output->write($content, false, OutputInterface::OUTPUT_RAW);

                return 0;
            }

            $document = ($this->splitFrontmatter)($content);
            $json = ($this->encodeJson)(['file' => $fileName, 'frontmatter' => $document->frontmatter, 'body' => $document->body]);
            $this->output->writeln($json, OutputInterface::OUTPUT_RAW);

            return 0;
        });
    }

    /**
     * Shows all files of a folder in full, each with the same header as in read:all.
     */
    public function readFolder(Thing $thing, string $folder): int
    {
        $files = array_values(array_filter(
            ($this->orderedFiles)($thing),
            fn (string $fileName) => str_starts_with($fileName, $folder),
        ));

        if ($files === []) {
            $this->output->getErrorStyle()->writeln("The thing has no folder $folder.");

            return 1;
        }

        $sections = [];
        $documents = [];

        foreach ($files as $fileName) {
            $content = (string) file_get_contents("$thing->folder/$fileName");
            $document = ($this->splitFrontmatter)($content);
            $documents[] = ['file' => $fileName, 'frontmatter' => $document->frontmatter, 'body' => $document->body];
            $sections[] = "==> $fileName <==\n".($content === '' ? '' : rtrim($content, "\n")."\n");
        }

        if ($this->option('json')) {
            $this->output->writeln(($this->encodeJson)($documents), OutputInterface::OUTPUT_RAW);

            return 0;
        }

        $this->output->write(implode("\n", $sections), false, OutputInterface::OUTPUT_RAW);

        return 0;
    }
}
