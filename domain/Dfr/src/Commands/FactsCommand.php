<?php

declare(strict_types=1);

namespace Domain\Dfr\Commands;

use Domain\Dfr\Actions\ReadFacts;
use Illuminate\Console\Command;
use Symfony\Component\Console\Output\OutputInterface;

class FactsCommand extends Command
{
    protected $signature = 'dfr:facts';

    protected $description = 'List the shared facts with their tags and first headings.';

    public function __construct(
        private ReadFacts $readFacts,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        foreach (($this->readFacts)() as $fact) {
            $line = "$fact->name [".implode(', ', $fact->tags).']'.($fact->heading === null ? '' : ": $fact->heading");
            $this->output->writeln($line, OutputInterface::OUTPUT_RAW);
        }

        return 0;
    }
}
