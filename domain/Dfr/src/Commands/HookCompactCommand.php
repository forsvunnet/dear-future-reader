<?php

declare(strict_types=1);

namespace Domain\Dfr\Commands;

use Domain\Dfr\Actions\ParseHookInput;
use Domain\Dfr\Actions\ReadSession;
use Domain\Dfr\Actions\ReadSkill;
use Domain\Dfr\Actions\ReadThing;
use Domain\Dfr\Actions\ThingReminder;
use Illuminate\Console\Command;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * The SessionStart hook for compact. A compaction can remove the skill from the context, so it prints the skill again.
 */
class HookCompactCommand extends Command
{
    protected $signature = 'dfr:hook:compact';

    protected $description = 'Hook for SessionStart with the matcher compact: print the thing and the skill again. Reads the hook JSON on stdin.';

    public function __construct(
        private ParseHookInput $parseHookInput,
        private ReadSession $readSession,
        private ReadThing $readThing,
        private ThingReminder $thingReminder,
        private ReadSkill $readSkill,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $input = ($this->parseHookInput)((string) stream_get_contents(STDIN));

        if ($input === null) {
            $this->output->getErrorStyle()->writeln('dfr: the hook input is not valid JSON with a session_id.');

            return 1;
        }

        $session = ($this->readSession)($input->session);

        if ($session->thing === null || ($this->readThing)($session->thing) === null) {
            return 0;
        }

        $this->line(($this->thingReminder)($session->thing));
        $this->output->write(($this->readSkill)(), false, OutputInterface::OUTPUT_RAW);

        return 0;
    }
}
