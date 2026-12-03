<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

/**
 * Reads the instructions of the dfr skill, for an agent that has not loaded the skill.
 */
class ReadSkill
{
    public function __invoke(): string
    {
        $folder = base_path('skills/dfr');

        return "dfr: these are the instructions of the dfr skill. The links are relative to $folder.\n\n"
            .file_get_contents("$folder/SKILL.md");
    }
}
