<?php

declare(strict_types=1);

use Domain\Dfr\Actions\ReadTablePage;
use Domain\Dfr\Actions\RenderTable;

/**
 * Writes the CSV to a temporary file and renders one page of it.
 */
function renderTablePage(string $csv, int $page = 1, int $pageSize = 200): string
{
    $path = tempnam(sys_get_temp_dir(), 'table').'.csv';
    file_put_contents($path, $csv);

    return app(RenderTable::class)('data.csv', app(ReadTablePage::class)($path, $page, $pageSize));
}

it('renders a CSV file as a table with the first row as the head', function () {
    $html = renderTablePage("Name,Note\n\"a, b\",\"<b>x</b>\"\n\nc,\"two\nlines\"\n");

    expect($html)
        ->toContain('<thead><tr><th>Name</th><th>Note</th></tr></thead>')
        ->toContain('<tr><td>a, b</td><td>&lt;b&gt;x&lt;/b&gt;</td></tr>')
        ->toContain("<tr><td>c</td><td>two\nlines</td></tr>")
        ->not->toContain('<b>x</b>');
});

it('gives the table the head and the rows of the page to copy as CSV and TSV', function () {
    $html = renderTablePage("Name,Note\n\"a, b\",c\nd,e\nf,g\n", page: 2, pageSize: 2);
    preg_match_all('/data-(csv|tsv)="([^"]*)"/', $html, $matches);
    $data = array_map(fn (string $value) => html_entity_decode($value, ENT_QUOTES), array_combine($matches[1], $matches[2]));

    expect($data)->toBe([
        'csv' => "Name,Note\nf,g\n",
        'tsv' => "Name\tNote\nf\tg\n",
    ]);
});

it('renders an empty CSV file as an empty text', function () {
    expect(renderTablePage(''))->toBe('');
});

it('reads only the rows of one page, and counts a line break in quotes as part of the row', function () {
    $path = tempnam(sys_get_temp_dir(), 'table').'.csv';
    file_put_contents($path, "N\n1\n\"2\nb\"\n3\n\n4\n5\n");

    $middle = app(ReadTablePage::class)($path, 2, 2);
    $last = app(ReadTablePage::class)($path, 3, 2);

    expect($middle->head)->toBe(['N'])
        ->and($middle->rows)->toBe([['3'], ['4']])
        ->and($middle->firstRow)->toBe(3)
        ->and($middle->totalRows)->toBe(5)
        ->and($last->rows)->toBe([['5']])
        ->and($last->totalRows)->toBe(5);
});

it('copies the full file, and the rows that show when the file has more than one page', function () {
    expect(renderTablePage("N\n1\n2\n", pageSize: 2))
        ->toContain("copyFile('csv')")
        ->toContain("copyFile('tsv')")
        ->not->toContain('rows as CSV')
        ->and(renderTablePage("N\n1\n2\n3\n", pageSize: 2))
        ->toContain('Copy 2 rows as CSV')
        ->toContain('Copy 2 rows as TSV');
});

it('shows a pager only when the file has more than one page', function () {
    expect(renderTablePage("N\n1\n2\n", pageSize: 2))->not->toContain('Next');

    $first = renderTablePage("N\n1\n2\n3\n", pageSize: 2);
    $second = renderTablePage("N\n1\n2\n3\n", page: 2, pageSize: 2);

    expect($first)
        ->toContain('Rows 1–2')
        ->toContain('<button type="button" class="dfr-button" wire:click="showTablePage(&quot;data.csv&quot;, 0)" disabled>Previous</button>')
        ->toContain('<button type="button" class="dfr-button" wire:click="showTablePage(&quot;data.csv&quot;, 2)">Next</button>')
        ->and($second)
        ->toContain('Rows 3–3')
        ->toContain('wire:click="showTablePage(&quot;data.csv&quot;, 3)" disabled>Next</button>');
});

it('lets the person pick the number of rows on a page only when the file has more rows than the smallest page', function () {
    $rows = implode("\n", range(1, 51));

    expect(renderTablePage("N\n".implode("\n", range(1, 50))."\n", pageSize: 50))->not->toContain('setTablePageSize')
        ->and(renderTablePage("N\n$rows\n", pageSize: 200))
        ->toContain('wire:change="setTablePageSize(&quot;data.csv&quot;, $event.target.value)"')
        ->toContain('<option value="50">50</option>')
        ->toContain('<option value="200" selected>200</option>');
});
