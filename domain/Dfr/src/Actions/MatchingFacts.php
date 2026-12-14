<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

use Domain\Dfr\Data\Fact;
use Domain\Dfr\Data\Thing;

/**
 * Finds the shared facts that have one or more of the tags of a thing.
 */
class MatchingFacts
{
    public function __construct(
        private ReadFacts $readFacts,
    ) {}

    /**
     * @return list<Fact>
     */
    public function __invoke(Thing $thing): array
    {
        if ($thing->tags === []) {
            return [];
        }

        return array_values(array_filter(($this->readFacts)(), fn (Fact $fact) => array_intersect($fact->tags, $thing->tags) !== []));
    }
}
