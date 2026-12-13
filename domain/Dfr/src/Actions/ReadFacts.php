<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

use Domain\Dfr\Data\Fact;
use Domain\Dfr\ValueObjects\FactsRoot;

/**
 * Reads all shared facts, sorted by name.
 */
class ReadFacts
{
    public function __construct(
        private FactsRoot $root,
        private ReadFact $readFact,
    ) {}

    /**
     * @return list<Fact>
     */
    public function __invoke(): array
    {
        $facts = [];

        // ponytail: reads every fact on each call. Fine for hundreds of facts. With many more, keep an index of the tags.
        foreach (glob($this->root->path.'/*.md') ?: [] as $path) {
            $fact = ($this->readFact)(basename($path, '.md'));

            if ($fact !== null) {
                $facts[] = $fact;
            }
        }

        return $facts;
    }
}
