<?php

declare(strict_types=1);

namespace Domain\Dfr\Livewire;

use Domain\Dfr\Actions\LastActive;
use Domain\Dfr\Actions\ListThings;
use Domain\Dfr\Actions\ProjectsByRecentActivity;
use Domain\Dfr\Actions\ReadSession;
use Domain\Dfr\Actions\SearchFacts;
use Domain\Dfr\Actions\SearchThings;
use Domain\Dfr\Actions\SortAsTree;
use Domain\Dfr\Actions\SortByRecentActivity;
use Domain\Dfr\Actions\ThingProjects;
use Domain\Dfr\Actions\ThingStars;
use Domain\Dfr\Contracts\ListActiveSessions;
use Domain\Dfr\Data\Thing;
use Domain\Dfr\Enums\SidebarMode;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use RuntimeException;

/**
 * The sidebar in two modes. The Active mode lists the Claude Code sessions of the last days, the last updated first.
 * The session keeps the mode. Without the session key the sidebar shows the Active mode.
 *
 * The Projects mode has two levels. The first level lists the projects. The second level lists the things of the
 * selected project, with each child under its parent and the most recently active first.
 *
 * The session keeps the selected project, so the sidebar stays on the same level when a new page opens.
 * Without the session key the sidebar shows the projects. A null value selects all projects.
 *
 * A search text puts the search results in place of both modes. The session keeps the search text too,
 * so the results stay when a result opens.
 */
class ThingList extends Component
{
    /** The ID of the thing that the page shows, or null on the start page. */
    #[Locked]
    public ?string $current = null;

    public string $search = '';

    public function mount(): void
    {
        $search = session('dfr.search');
        $this->search = is_string($search) ? $search : '';
    }

    public function updatedSearch(): void
    {
        session()->put('dfr.search', $this->search);
    }

    public function showMode(SidebarMode $mode): void
    {
        session()->put('dfr.mode', $mode->value);
    }

    public function selectProject(?string $path): void
    {
        session()->put('dfr.project', $path);
    }

    public function showProjects(): void
    {
        session()->forget('dfr.project');
    }

    public function render(ListThings $listThings, LastActive $lastActive, SortByRecentActivity $sortByRecentActivity, SortAsTree $sortAsTree, ThingProjects $thingProjects, ProjectsByRecentActivity $projectsByRecentActivity, SearchThings $searchThings, SearchFacts $searchFacts, ThingStars $thingStars, ListActiveSessions $listActiveSessions, ReadSession $readSession): View
    {
        if (trim($this->search) !== '') {
            // The session keeps the search text, so a failed search must not break every page.
            try {
                $results = $searchThings($this->search);
                $facts = $searchFacts($this->search);
                $error = null;
            } catch (RuntimeException $exception) {
                $results = [];
                $facts = [];
                $error = $exception->getMessage();
            }

            return view('dfr::thing-list', [
                'level' => 'search',
                'results' => $results,
                'facts' => $facts,
                'error' => $error,
            ]);
        }

        $mode = session('dfr.mode');

        if ((is_string($mode) ? SidebarMode::tryFrom($mode) : null) !== SidebarMode::Projects) {
            $sessions = $listActiveSessions();
            $sessionThings = [];

            foreach ($sessions as $session) {
                $sessionThings[$session->id] = $readSession($session->id)->thing;
            }

            return view('dfr::thing-list', [
                'level' => 'active',
                'sessions' => $sessions,
                'sessionThings' => $sessionThings,
            ]);
        }

        $things = $listThings();
        $times = [];
        $paths = [];

        foreach ($things as $thing) {
            $times[$thing->id] = $lastActive($thing);
            $paths[$thing->id] = $thingProjects($thing);
        }

        // session()->has() is false for a null value, so it cannot tell "all projects" from "no selection".
        if (! session()->exists('dfr.project')) {
            return view('dfr::thing-list', [
                'level' => 'projects',
                'hasThings' => $things !== [],
                'projectPaths' => $projectsByRecentActivity($paths, $times),
            ]);
        }

        $project = session('dfr.project');

        // The stars compare all things, so the selected project does not change them.
        $stars = $thingStars($things);

        if ($project !== null) {
            $things = array_values(array_filter($things, fn (Thing $thing) => in_array($project, $paths[$thing->id], true)));
        }

        return view('dfr::thing-list', [
            'level' => 'things',
            'project' => $project,
            'rows' => $sortAsTree($sortByRecentActivity($things, $times)),
            'times' => $times,
            'stars' => $stars,
            'projects' => array_map(fn (array $list) => array_map(basename(...), $list), $paths),
        ]);
    }
}
