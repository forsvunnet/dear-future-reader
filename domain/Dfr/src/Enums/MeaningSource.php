<?php

declare(strict_types=1);

namespace Domain\Dfr\Enums;

/**
 * Where a match of the search by meaning comes from. The value is the name of the QMD collection.
 */
enum MeaningSource: string
{
    case Thing = 'things';
    case Fact = 'facts';
}
