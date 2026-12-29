<?php

declare(strict_types=1);

namespace Domain\Dfr\Enums;

/**
 * What a session needs from the person. A session has one mark.
 */
enum SessionMark
{
    /** The session asks the person for a decision or an action. */
    case Decision;
    /** The last turn ended after the person went to another session. */
    case Unread;
    /** Claude works on a turn. */
    case Running;
    case None;
}
