<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

/**
 * The text that tells the agent which thing the session works on.
 */
class ThingReminder
{
    public function __invoke(string $id): string
    {
        return "dfr: this session works on the thing $id. Store in the thing what a later session needs: "
            ."durable facts, decisions and their reasons, the next step, and the files you work on, like spreadsheets. "
            ."Log the work with dfr $id work:log.";
    }
}
