<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

use League\CommonMark\Util\HtmlElement;

/**
 * Renders a code file as a code block for the Web UI. Shiki colors the block in the browser.
 * The code is escaped, so it cannot run in the browser. See domain/Dfr/resources/js/highlight.js.
 */
class RenderCode
{
    public function __invoke(string $fileName, string $content): string
    {
        $extension = pathinfo($fileName, PATHINFO_EXTENSION);
        $language = $extension === 'py' ? 'python' : $extension;

        // HtmlElement escapes the attribute values. The key changes with the code, so Livewire swaps the colored block.
        return (string) new HtmlElement('div', [
            'x-data' => '',
            'x-highlight' => '',
            'data-lang' => $language,
            'wire:ignore' => '',
            'wire:key' => 'code-'.sha1($language."\n".$content),
        ], new HtmlElement('pre', [], new HtmlElement('code', ['class' => "language-$language"], e($content))));
    }
}
