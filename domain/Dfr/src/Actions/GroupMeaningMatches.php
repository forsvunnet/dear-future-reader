<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

use Domain\Dfr\Data\MeaningGroup;
use Domain\Dfr\Data\MeaningMatch;
use Domain\Dfr\Enums\MeaningSource;

/**
 * Puts the matches of the search by meaning together by thing and by shared fact, in the order of the best match of each.
 * The index can still hold a thing or a fact that is gone. Its matches are left out.
 */
class GroupMeaningMatches
{
    public function __construct(
        private ListThings $listThings,
        private ReadFacts $readFacts,
    ) {}

    /**
     * @param  list<MeaningMatch>  $matches
     * @return list<MeaningGroup>
     */
    public function __invoke(array $matches): array
    {
        $thingNames = [];

        foreach (($this->listThings)() as $thing) {
            $thingNames[$thing->id] = $thing->name;
        }

        $factTitles = [];

        foreach (($this->readFacts)() as $fact) {
            $factTitles[$fact->name] = $fact->heading ?? $fact->name;
        }

        $byOwner = [];

        foreach ($matches as $match) {
            $known = $match->source === MeaningSource::Thing ? isset($thingNames[$match->owner]) : isset($factTitles[$match->owner]);

            if ($known) {
                $byOwner[$match->source->value.'/'.$match->owner][] = $match;
            }
        }

        $groups = [];

        foreach ($byOwner as $ownerMatches) {
            $first = $ownerMatches[0];

            $groups[] = $first->source === MeaningSource::Thing
                ? new MeaningGroup(route('dfr.thing', $first->owner), $thingNames[$first->owner], $first->owner, $ownerMatches)
                : new MeaningGroup(route('dfr.fact', $first->owner), $factTitles[$first->owner], "fact $first->owner", $ownerMatches);
        }

        return $groups;
    }
}
