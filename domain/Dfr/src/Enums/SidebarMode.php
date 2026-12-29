<?php

declare(strict_types=1);

namespace Domain\Dfr\Enums;

/**
 * What the sidebar lists when there is no search text.
 */
enum SidebarMode: string
{
    /** The Claude Code sessions that were active in the last days. */
    case Active = 'active';
    /** The projects, then the things of the selected project. */
    case Projects = 'projects';
}
