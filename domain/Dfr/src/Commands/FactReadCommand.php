<?php

declare(strict_types=1);

namespace Domain\Dfr\Commands;

use Domain\Dfr\Actions\ReadFact;
use Illuminate\Console\Command;
use Symfony\Component\Console\Output\OutputInterface;

class FactReadCommand extends Command
{
    protected $signature = 'dfr:fact:read {name : The name of the fact, like sap-gift-cards}';

    protected $description = 'Show a shared fact.';

    public function __construct(
        private ReadFact $readFact,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $name = preg_replace('/\.md$/', '', $this->argument('name')) ?? '';
        $fact = ($this->readFact)($name);

        if ($fact === null) {
            $this->output->getErrorStyle()->writeln("There is no fact $name. Run `dfr facts` to see all facts.");

            return 1;
        }

        $this->output->write((string) file_get_contents($fact->path), false, OutputInterface::OUTPUT_RAW);

        return 0;
    }
}
