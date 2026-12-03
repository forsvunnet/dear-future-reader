<?php

declare(strict_types=1);

namespace Domain\Dfr\Enums;

/**
 * The numbers of rows that a page of a table file can show in the Web UI.
 */
enum TablePageSize: int
{
    case Small = 50;
    case Medium = 200;
    case Large = 1000;
}
