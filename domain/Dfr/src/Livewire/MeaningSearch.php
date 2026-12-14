<?php

declare(strict_types=1);

namespace Domain\Dfr\Livewire;

use Domain\Dfr\Actions\GroupMeaningMatches;
use Domain\Dfr\Contracts\SearchByMeaning;
use Domain\Dfr\Data\MeaningMatch;
use Domain\Dfr\Enums\MeaningSource;
use Domain\Dfr\ValueObjects\Qmd;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use RuntimeException;

/**
 * The search by meaning under the word search results. It runs only when the user asks for it, because it takes seconds.
 *
 * The sidebar gives each search text its own copy of this component. A poll of the sidebar does not render it again, so the search does not run again.
 * The session keeps the matches of the last search, so a new page shows them without a new search.
 */
class MeaningSearch extends Component
{
    #[Locked]
    public string $text = '';

    public bool $started = false;

    public function mount(): void
    {
        $this->started = $this->lastSearch() !== null;
    }

    public function start(): void
    {
        $this->started = true;
    }

    public function render(Qmd $qmd, SearchByMeaning $searchByMeaning, GroupMeaningMatches $groupMeaningMatches): View
    {
        if ($qmd->path === null) {
            return view('dfr::meaning-search', ['installed' => false]);
        }

        if (! $this->started) {
            return view('dfr::meaning-search', ['installed' => true, 'groups' => null, 'error' => null]);
        }

        $matches = $this->lastSearch();
        $error = null;

        if ($matches === null) {
            try {
                $matches = $searchByMeaning($this->text);
                $this->saveLastSearch($matches);
            } catch (RuntimeException $exception) {
                $matches = [];
                $error = $exception->getMessage();
            }
        }

        return view('dfr::meaning-search', ['installed' => true, 'groups' => $groupMeaningMatches($matches), 'error' => $error]);
    }

    /**
     * The session stores its values as JSON, so the matches go in as plain lists.
     *
     * @param  list<MeaningMatch>  $matches
     */
    private function saveLastSearch(array $matches): void
    {
        session()->put('dfr.meaning', [
            'text' => $this->text,
            'matches' => array_map(fn (MeaningMatch $match) => [$match->owner, $match->file, $match->line, $match->text, $match->score, $match->source->value], $matches),
        ]);
    }

    /**
     * The matches of the last search, or null when the last search had another text.
     *
     * @return list<MeaningMatch>|null
     */
    private function lastSearch(): ?array
    {
        $last = session('dfr.meaning');

        if (data_get($last, 'text') !== $this->text || ! is_array(data_get($last, 'matches'))) {
            return null;
        }

        $matches = [];

        foreach (data_get($last, 'matches') as $match) {
            // A session from an older version of the app can hold another shape.
            $source = is_array($match) && is_string($match[5] ?? null) ? MeaningSource::tryFrom($match[5]) : null;

            if ($source === null || ! is_string($match[0] ?? null) || ! is_string($match[1] ?? null) || ! is_int($match[2] ?? null) || ! is_string($match[3] ?? null) || ! is_numeric($match[4] ?? null)) {
                return null;
            }

            // JSON gives a score of 1.0 back as 1.
            $matches[] = new MeaningMatch($source, $match[0], $match[1], $match[2], $match[3], (float) $match[4]);
        }

        return $matches;
    }
}
