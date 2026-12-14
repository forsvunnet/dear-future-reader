<?php

declare(strict_types=1);

namespace Domain\Dfr\Livewire;

use Domain\Dfr\Actions\ReadFact;
use Domain\Dfr\Actions\RenderBody;
use Domain\Dfr\Actions\SplitFrontmatter;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The page that shows one shared fact. Agents write facts with `dfr fact:write`, so the page does not edit them.
 */
#[Layout('dfr::layout')]
class FactPage extends Component
{
    #[Locked]
    public string $name;

    public function render(ReadFact $readFact, SplitFrontmatter $splitFrontmatter, RenderBody $renderBody): View
    {
        $fact = $readFact($this->name) ?? abort(404);
        $content = (string) file_get_contents($fact->path);

        return view('dfr::fact-page', [
            'fact' => $fact,
            'frontmatter' => $splitFrontmatter($content)->frontmatter,
            'body' => $renderBody("$fact->name.md", $content, []),
        ])->title($fact->heading ?? $fact->name);
    }
}
