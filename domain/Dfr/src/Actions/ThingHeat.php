<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

use Domain\Dfr\Data\Thing;

/**
 * Calculates how hot a thing is, from its command log and its Markdown files. A thing with no commands has no heat.
 *
 * heat = log2(1 + work) + sessions + 2 * active + 0.25 * size * freshness
 *
 * - work: 1 for each command, or 0.2 for a command that only reads. The value halves every 6 hours.
 * - sessions: 1 for each Claude Code session. The value halves every 24 hours after its last command.
 * - active: the number of Claude Code sessions with a command in the last 30 minutes.
 * - size: log2(1 + files) + log2(1 + kilobytes) of the Markdown files.
 * - freshness: 1 at the last command. It halves every 24 hours, so an old and large thing goes cold.
 */
class ThingHeat
{
    public function __construct(
        private ReadLog $readLog,
        private IsReadCommand $isReadCommand,
    ) {}

    public function __invoke(Thing $thing): float
    {
        $work = 0.0;
        $lastAge = null;
        $sessionAges = [];

        foreach (($this->readLog)($thing) as $entry) {
            $time = strtotime($entry->time);

            if ($time === false) {
                continue;
            }

            // A clock that changed can put a command in the future.
            $age = max(0, now()->getTimestamp() - $time);
            $work += (($this->isReadCommand)($entry->command) ? 0.2 : 1) * $this->decay($age, 6);
            $lastAge = min($lastAge ?? $age, $age);

            // These two are not Claude Code sessions.
            if ($entry->session !== 'web' && $entry->session !== 'unknown') {
                $sessionAges[$entry->session] = min($sessionAges[$entry->session] ?? $age, $age);
            }
        }

        if ($lastAge === null) {
            return 0.0;
        }

        $sessions = array_sum(array_map(fn (int $age) => $this->decay($age, 24), $sessionAges));
        // ponytail: a session that runs no dfr command for 30 minutes does not count as active. Read the Claude Code transcript times if that matters.
        $active = count(array_filter($sessionAges, fn (int $age) => $age < 30 * 60));

        return log(1 + $work, 2) + $sessions + 2 * $active + 0.25 * $this->size($thing) * $this->decay($lastAge, 24);
    }

    /**
     * @return float From 1 at age 0 to 0. The value halves each time the half-life passes.
     */
    public function decay(int $ageInSeconds, int $halfLifeInHours): float
    {
        return 2 ** (-$ageInSeconds / ($halfLifeInHours * 3600));
    }

    public function size(Thing $thing): float
    {
        $sizes = [];

        foreach ($thing->files as $file) {
            $path = "$thing->folder/$file";

            if (str_ends_with($file, '.md') && is_file($path)) {
                $sizes[] = filesize($path) ?: 0;
            }
        }

        return log(1 + count($sizes), 2) + log(1 + array_sum($sizes) / 1024, 2);
    }
}
