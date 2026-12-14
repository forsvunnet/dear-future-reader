<div>
    <header class="dfr-column-header dfr-line">
        <h1 class="dfr-title min-w-0 truncate" title="{{ $fact->heading ?? $fact->name }}">{{ $fact->heading ?? $fact->name }}</h1>
        <span class="dfr-muted shrink-0">{{ $fact->name }}</span>
        <button type="button" x-data x-on:click="copyText(@js('dfr fact:read ' . $fact->name))" class="dfr-button shrink-0">Copy</button>
    </header>

    <div class="px-4 py-6">
        <dl class="mb-6 grid grid-cols-[auto_1fr] gap-x-4">
            <dt class="dfr-label">Tags</dt>
            <dd>{{ implode(', ', $fact->tags) }}</dd>
        </dl>

        <section class="dfr-file dfr-line border">
            @if ($frontmatter !== null)
                <pre class="dfr-line dfr-muted overflow-x-auto border-b px-4 py-2">{{ $frontmatter }}</pre>
            @endif
            {{-- RenderBody escapes HTML in a file, so it cannot run in the browser. --}}
            <div class="dfr-markdown px-4 py-4">
                {!! $body !!}
            </div>
        </section>
    </div>
</div>
