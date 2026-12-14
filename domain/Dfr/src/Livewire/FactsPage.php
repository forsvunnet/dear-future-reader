<?php

declare(strict_types=1);

namespace Domain\Dfr\Livewire;

use Domain\Dfr\Actions\ReadFacts;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * The page that lists all shared facts with their tags.
 */
#[Layout('dfr::layout')]
class FactsPage extends Component
{
    public function render(ReadFacts $readFacts): View
    {
        return view('dfr::facts-page', ['facts' => $readFacts()])->title('Shared facts');
    }
}
