{{-- The poll keeps the times, the order and the stars up to date while sessions work. --}}
<nav aria-label="Things" wire:poll.30s>
    <div class="dfr-line border-b px-4 py-2">
        <label for="dfr-search" class="sr-only">Search the things</label>
        <input id="dfr-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Search" autocomplete="off" class="dfr-input w-full">
    </div>
    @if ($level !== 'search')
        <div role="group" aria-label="Sidebar mode" class="dfr-line flex gap-2 border-b px-4 py-2">
            <button type="button" wire:click="showMode('active')" aria-pressed="{{ $level === 'active' ? 'true' : 'false' }}" class="dfr-button dfr-mode cursor-pointer">Active</button>
            <button type="button" wire:click="showMode('projects')" aria-pressed="{{ $level === 'active' ? 'false' : 'true' }}" class="dfr-button dfr-mode cursor-pointer">Projects</button>
        </div>
    @endif
    @if ($level === 'search')
        @if ($error !== null)
            <p role="alert" class="px-4 py-2">The search failed: {{ $error }}</p>
        @elseif ($results === [] && $facts === [])
            <p class="px-4 py-2">No thing or shared fact contains all the words.</p>
        @else
            <ul>
                @foreach ($results as $result)
                    <li class="dfr-line border-b">
                        <a
                            href="{{ route('dfr.thing', $result->id) }}"
                            @if ($result->id === $current) aria-current="page" @endif
                            class="dfr-sidebar-link block px-4 py-2"
                        >
                            <span class="block">{{ $result->name }}</span>
                            <span class="dfr-muted block">
                                {{ $result->id }}
                                @if ($result->matches !== [])
                                    · {{ count($result->matches) }} {{ count($result->matches) === 1 ? 'line' : 'lines' }}
                                @endif
                            </span>
                            {{-- ponytail: three lines keep the list short. To see all lines, run dfr search. --}}
                            @foreach (array_slice($result->matches, 0, 3) as $match)
                                <span class="dfr-muted block truncate" title="{{ $match->text }}">{{ $match->file }}:{{ $match->line }} {{ trim($match->text) }}</span>
                            @endforeach
                        </a>
                    </li>
                @endforeach
            </ul>
            @if ($facts !== [])
                <h2 class="dfr-label px-4 pt-4 pb-2">Shared facts</h2>
                <ul>
                    @foreach ($facts as $fact)
                        <li class="dfr-line border-b">
                            <a href="{{ route('dfr.fact', $fact->name) }}" class="dfr-sidebar-link block px-4 py-2">
                                <span class="block">{{ $fact->heading ?? $fact->name }}</span>
                                <span class="dfr-muted block">
                                    {{ $fact->name }}
                                    @if ($fact->matches !== [])
                                        · {{ count($fact->matches) }} {{ count($fact->matches) === 1 ? 'line' : 'lines' }}
                                    @endif
                                </span>
                                @foreach (array_slice($fact->matches, 0, 3) as $match)
                                    <span class="dfr-muted block truncate" title="{{ $match->text }}">{{ $match->file }}:{{ $match->line }} {{ trim($match->text) }}</span>
                                @endforeach
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        @endif
        {{-- Each search text gets its own copy, so the QMD results of an old text do not stay. --}}
        @livewire(\Domain\Dfr\Livewire\MeaningSearch::class, ['text' => $search], key('meaning-'.md5($search)))
    @elseif ($level === 'active')
        @if ($sessions === [])
            <p class="px-4 py-2">No session was active in the last 7 days.</p>
        @else
            <ul>
                @foreach ($sessions as $session)
                    @php($time = \Illuminate\Support\Carbon::createFromTimestamp($session->lastUpdated))
                    @php($thing = $sessionThings[$session->id])
                    @php($appLink = 'claude://code/continue?session='.$session->desktopId)
                    {{-- Keep this out of the tag. Livewire puts its @if comments inside a tag that has "->" between quotes. --}}
                    @php($href = $thing === null ? $appLink : route('dfr.thing', $thing))
                    <li class="dfr-line border-b" wire:key="session-{{ $session->id }}">
                        {{-- A session with no thing has no page here, so its row opens the Claude app. --}}
                        <a
                            href="{{ $href }}"
                            @if ($thing === null) title="Open in the Claude app" @endif
                            @if ($thing !== null && $thing === $current) aria-current="page" @endif
                            class="dfr-sidebar-link flex gap-2 px-4 pt-2"
                        >
                            <span class="w-3 shrink-0">
                                @switch ($session->mark)
                                    @case (\Domain\Dfr\Enums\SessionMark::Decision)
                                        <span role="img" aria-label="Needs a decision" title="Needs a decision" class="dfr-mark-decision">●</span>
                                        @break
                                    @case (\Domain\Dfr\Enums\SessionMark::Unread)
                                        <span role="img" aria-label="Unread" title="Unread">○</span>
                                        @break
                                    @case (\Domain\Dfr\Enums\SessionMark::Running)
                                        <span role="img" aria-label="Running" title="Running" class="dfr-muted">▶</span>
                                        @break
                                @endswitch
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block break-words">{{ $session->title }}</span>
                                <span class="dfr-muted block">
                                    <span title="{{ $session->project }}">{{ basename($session->project) }}</span> · <time datetime="{{ $time->toIso8601String() }}" title="{{ $time->toIso8601String() }}">{{ $time->diffForHumans() }}</time>
                                </span>
                                @if ($session->question !== null)
                                    <span class="block break-words">{{ $session->question }}</span>
                                @endif
                            </span>
                        </a>
                        <div class="dfr-muted pr-4 pb-2 pl-9">
                            @if ($thing !== null)
                                {{ $thing }} · <a href="{{ $appLink }}">Open in app</a>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    @elseif ($level === 'projects')
        @if (! $hasThings)
            <p class="px-4 py-2">There are no things. Make one with <code>dfr init "name"</code>.</p>
        @else
            <ul>
                <li class="dfr-line border-b">
                    <button type="button" wire:click="selectProject(null)" class="dfr-sidebar-link block w-full cursor-pointer px-4 py-2 text-left">All projects</button>
                </li>
                @foreach ($projectPaths as $path)
                    <li class="dfr-line border-b">
                        <button type="button" wire:click="selectProject(@js($path))" title="{{ $path }}" class="dfr-sidebar-link block w-full cursor-pointer px-4 py-2 text-left">{{ basename($path) }}</button>
                    </li>
                @endforeach
            </ul>
        @endif
    @else
        <div class="dfr-line border-b">
            <button type="button" wire:click="showProjects" class="dfr-sidebar-link block w-full cursor-pointer px-4 py-2 text-left">
                <span class="dfr-muted block">← Projects</span>
                <span class="block" @if ($project !== null) title="{{ $project }}" @endif>{{ $project === null ? 'All projects' : basename($project) }}</span>
            </button>
        </div>
        @if ($rows === [])
            <p class="px-4 py-2">There are no things in this project.</p>
        @else
            <ul>
                @foreach ($rows as $row)
                    @php($time = \Illuminate\Support\Carbon::createFromTimestamp($times[$row->thing->id]))
                    <li class="dfr-line border-b">
                        {{-- Each level of the tree has more indent. --}}
                        <a
                            href="{{ route('dfr.thing', $row->thing->id) }}"
                            @if ($row->thing->id === $current) aria-current="page" @endif
                            class="dfr-sidebar-link block py-2 pr-4"
                            style="padding-left: calc(1rem + {{ $row->depth * 2 }}ch)"
                        >
                            <span class="flex items-start justify-between gap-2">
                                <span class="min-w-0 break-words">{{ $row->thing->name }}</span>
                                <span class="dfr-stars" role="img" aria-label="{{ number_format($stars[$row->thing->id], 1) }} of 4 stars" title="Hotness: {{ number_format($stars[$row->thing->id], 5) }} of 4">★★★★<span class="dfr-stars-fill" style="width: {{ number_format($stars[$row->thing->id] * 25, 3) }}%">★★★★</span></span>
                            </span>
                            <span class="dfr-muted block">
                                {{ $row->thing->id }} · <time datetime="{{ $time->toIso8601String() }}" title="{{ $time->toIso8601String() }}">{{ $time->diffForHumans() }}</time>
                            </span>
                            @if ($projects[$row->thing->id] !== [])
                                <span class="dfr-muted block">{{ implode(', ', $projects[$row->thing->id]) }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    @endif
</nav>
