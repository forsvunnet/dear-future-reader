<div>
    <header class="dfr-column-header dfr-line">
        <h1 class="dfr-title">Shared facts</h1>
    </header>

    <div class="px-4 py-6">
        @if ($facts === [])
            <p>There are no shared facts. An agent writes one with <code>dfr fact:write</code>.</p>
        @else
            <ul>
                @foreach ($facts as $fact)
                    <li class="mb-2">
                        <a href="{{ route('dfr.fact', $fact->name) }}">{{ $fact->heading ?? $fact->name }}</a>
                        <span class="dfr-muted">{{ $fact->name }} · {{ implode(', ', $fact->tags) }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
