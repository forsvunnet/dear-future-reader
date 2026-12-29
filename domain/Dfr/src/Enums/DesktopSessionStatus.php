<?php

declare(strict_types=1);

namespace Domain\Dfr\Enums;

/**
 * What a session does in the Claude desktop app.
 */
enum DesktopSessionStatus
{
    /** Claude works on a turn. */
    case Running;
    /** No turn is open. The session can wait for the person, or be done. */
    case Idle;
    case Archived;
}
