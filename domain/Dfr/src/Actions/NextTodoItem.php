<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

use Domain\Dfr\Data\Thing;

/**
 * Finds the first item that is not ticked, in all todo lists of a thing.
 */
class NextTodoItem
{
    public function __construct(
        private FindTodoLists $findTodoLists,
    ) {}

    public function __invoke(Thing $thing): ?string
    {
        foreach (($this->findTodoLists)($thing) as $list) {
            foreach ($list->items as $item) {
                if (! $item->ticked) {
                    return $item->text;
                }
            }
        }

        return null;
    }
}
