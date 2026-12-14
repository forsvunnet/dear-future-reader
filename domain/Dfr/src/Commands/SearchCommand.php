<?php

declare(strict_types=1);

namespace Domain\Dfr\Commands;

use Domain\Dfr\Actions\EncodeJson;
use Domain\Dfr\Actions\SearchFacts;
use Domain\Dfr\Actions\SearchThings;
use Illuminate\Console\Command;
use Symfony\Component\Console\Output\OutputInterface;

class SearchCommand extends Command
{
    protected $signature = 'dfr:search {text* : The words to find. Case is ignored.} {--json : Show the output as JSON}';

    protected $description = 'Find the things and the shared facts that contain all the words.';

    public function __construct(
        private SearchThings $searchThings,
        private SearchFacts $searchFacts,
        private EncodeJson $encodeJson,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $text = implode(' ', $this->argument('text'));

        if (trim($text) === '') {
            $this->output->getErrorStyle()->writeln('Give a text to find.');

            return 1;
        }

        $results = ($this->searchThings)($text);
        $facts = ($this->searchFacts)($text);

        if ($this->option('json')) {
            $this->output->writeln(($this->encodeJson)(['things' => $results, 'facts' => $facts]), OutputInterface::OUTPUT_RAW);

            return 0;
        }

        foreach ($results as $result) {
            $this->output->writeln("$result->id\t$result->name", OutputInterface::OUTPUT_RAW);

            foreach ($result->matches as $match) {
                $this->output->writeln("$result->id\t$match->file\t$match->line\t$match->text", OutputInterface::OUTPUT_RAW);
            }
        }

        // A fact has no ID, so its first column is "fact:NAME", the same words as the command that reads it.
        foreach ($facts as $fact) {
            $this->output->writeln("fact:$fact->name\t".($fact->heading ?? $fact->name), OutputInterface::OUTPUT_RAW);

            foreach ($fact->matches as $match) {
                $this->output->writeln("fact:$fact->name\t$match->file\t$match->line\t$match->text", OutputInterface::OUTPUT_RAW);
            }
        }

        return 0;
    }
}
