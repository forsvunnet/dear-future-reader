<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

use Domain\Dfr\Data\Thing;

/**
 * Gives each thing 0 to 4 stars for its heat. The hottest thing has 4 stars, and the others are a share of it.
 */
class ThingStars
{
    public function __construct(
        private ThingHeat $thingHeat,
    ) {}

    /**
     * @param  list<Thing>  $things
     * @return array<string, float> The stars by thing ID.
     */
    public function __invoke(array $things): array
    {
        $heats = [];

        foreach ($things as $thing) {
            $heats[$thing->id] = ($this->thingHeat)($thing);
        }

        $highest = max([0.0, ...array_values($heats)]);

        return array_map(fn (float $heat) => $highest > 0 ? 4 * $heat / $highest : 0.0, $heats);
    }
}
