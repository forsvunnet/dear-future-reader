<?php

declare(strict_types=1);

namespace Domain\Dfr\Commands;

use Domain\Dfr\Actions\JoinFrontmatter;
use Domain\Dfr\Actions\ParseYaml;
use Domain\Dfr\Actions\ReadFact;
use Domain\Dfr\Actions\ReadInput;
use Domain\Dfr\Actions\SplitFrontmatter;
use Domain\Dfr\Actions\ValidSlug;
use Domain\Dfr\Actions\WriteFileAtomically;
use Domain\Dfr\Data\Document;
use Domain\Dfr\ValueObjects\FactsRoot;
use Illuminate\Console\Command;
use RuntimeException;
use Symfony\Component\Yaml\Yaml;

class FactWriteCommand extends Command
{
    protected $signature = 'dfr:fact:write {name : The name of the fact, like sap-gift-cards}
        {content?* : The content. With none, it comes from the pipe.}
        {--tag=* : A tag of the fact. With none, the fact keeps its tags.}';

    protected $description = 'Write a shared fact. Overwrites the fact if it exists.';

    public function __construct(
        private FactsRoot $root,
        private ValidSlug $validSlug,
        private ReadInput $readInput,
        private ReadFact $readFact,
        private SplitFrontmatter $splitFrontmatter,
        private ParseYaml $parseYaml,
        private JoinFrontmatter $joinFrontmatter,
        private WriteFileAtomically $writeFile,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $errors = $this->output->getErrorStyle();
        // An agent can give the filename, like "sap.md".
        $name = preg_replace('/\.md$/', '', $this->argument('name')) ?? '';
        $tags = array_values(array_unique(array_map(strtolower(...), array_filter($this->option('tag'), is_string(...)))));

        foreach ([$name, ...$tags] as $slug) {
            if (! ($this->validSlug)($slug)) {
                $errors->writeln("$slug is not a valid name or tag. Use lowercase letters, digits and \"-\".");

                return 1;
            }
        }

        $tags = $tags !== [] ? $tags : (($this->readFact)($name)->tags ?? []);

        if ($tags === []) {
            $errors->writeln('Give one or more tags with --tag. A fact with no tags shows in no thing.');

            return 1;
        }

        $content = ($this->readInput)($this->argument('content'));

        if (trim($content) === '') {
            $errors->writeln('Give the content of the fact as arguments or through a pipe.');

            return 1;
        }

        $document = ($this->splitFrontmatter)($content);
        $yaml = $document->frontmatter === null ? null : ($this->parseYaml)($document->frontmatter);

        if ($yaml?->error !== null) {
            $errors->writeln("The frontmatter is not valid: {$yaml->error}");

            return 1;
        }

        // Keep the other keys of the frontmatter. Level 1 writes the tags on one line: "tags: [sap, outnordic]".
        $frontmatter = rtrim(Yaml::dump([...($yaml->values ?? []), 'tags' => $tags], 1));

        if (! is_dir($this->root->path) && ! @mkdir($this->root->path, 0777, true) && ! is_dir($this->root->path)) {
            throw new RuntimeException("Could not make the folder {$this->root->path}.");
        }

        // ponytail: no lock. When two sessions write the same fact at once, the last write wins.
        ($this->writeFile)($this->root->file($name), ($this->joinFrontmatter)(new Document($frontmatter, $document->body)));

        return 0;
    }
}
