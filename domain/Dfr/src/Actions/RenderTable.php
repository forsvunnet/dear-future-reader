<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

use Domain\Dfr\Data\TablePage;
use Domain\Dfr\Enums\TablePageSize;
use League\CommonMark\Util\HtmlElement;

/**
 * Renders one page of a table file as an HTML table for the Web UI.
 * The table has buttons that copy the full file or the rows that show as CSV or TSV, buttons that show the previous or the next page,
 * and a list to pick the number of rows on a page.
 * The text of each cell is escaped, so it cannot run in the browser.
 * See domain/Dfr/resources/js/copy-table.js, ThingPage::showTablePage and ThingPage::setTablePageSize.
 */
class RenderTable
{
    public function __construct(
        private TableToCsv $tableToCsv,
        private TableToTsv $tableToTsv,
    ) {}

    public function __invoke(string $fileName, TablePage $page): string
    {
        if ($page->head === []) {
            return '';
        }

        $table = [$page->head, ...$page->rows];

        // The full file comes from ThingPage::fileText, so a large file is not in the page.
        $copyButtons = array_map(
            fn (string $format) => $this->copyButton("copyFile('{$format}')", 'Copy '.strtoupper($format)),
            ['csv', 'tsv'],
        );

        // The rows that show are in the data attributes. With one page, the full file is the same text.
        $count = count($page->rows);
        $copyPageButtons = $this->pager($fileName, $page) === [] ? [] : array_map(
            fn (string $format) => $this->copyButton("copy('{$format}')", "Copy $count rows as ".strtoupper($format)),
            ['csv', 'tsv'],
        );

        // HtmlElement escapes the attribute values.
        return (string) new HtmlElement('div', [
            'x-data' => 'copyTable',
            'class' => 'dfr-table',
            'data-file' => $fileName,
            'data-csv' => ($this->tableToCsv)($table),
            'data-tsv' => ($this->tableToTsv)($table),
        ], [
            new HtmlElement('div', ['class' => 'dfr-table-actions'], [
                ...$copyButtons,
                ...$copyPageButtons,
                ...$this->pager($fileName, $page),
                ...$this->pageSizeList($fileName, $page),
                new HtmlElement('span', ['role' => 'status', 'class' => 'dfr-muted', 'x-text' => 'message'], ''),
            ]),
            new HtmlElement('table', [], [
                new HtmlElement('thead', [], $this->row($page->head, 'th')),
                new HtmlElement('tbody', [], array_map(fn (array $row) => $this->row($row, 'td'), $page->rows)),
            ]),
        ]);
    }

    /**
     * The label of the rows that show, and the buttons to the previous and the next page.
     * A file with only one page has no pager.
     *
     * @return list<HtmlElement>
     */
    public function pager(string $fileName, TablePage $page): array
    {
        $lastRow = $page->firstRow + count($page->rows) - 1;

        if ($page->page === 1 && $lastRow >= $page->totalRows) {
            return [];
        }

        $label = $page->rows === [] ? 'No rows on this page' : "Rows {$page->firstRow}–{$lastRow}";

        return [
            $this->pageButton($fileName, $page->page - 1, 'Previous', $page->page === 1),
            new HtmlElement('span', ['class' => 'dfr-muted'], $label),
            $this->pageButton($fileName, $page->page + 1, 'Next', $lastRow >= $page->totalRows),
        ];
    }

    /**
     * A file that fits on the smallest page has no list.
     *
     * @return list<HtmlElement>
     */
    public function pageSizeList(string $fileName, TablePage $page): array
    {
        if ($page->totalRows <= TablePageSize::Small->value) {
            return [];
        }

        $options = array_map(fn (TablePageSize $size) => new HtmlElement(
            'option',
            ['value' => (string) $size->value, 'selected' => $size->value === $page->pageSize],
            (string) $size->value,
        ), TablePageSize::cases());

        return [new HtmlElement('label', ['class' => 'dfr-muted'], [
            new HtmlElement('span', [], 'Rows on a page '),
            new HtmlElement('select', [
                'class' => 'dfr-button',
                'wire:change' => 'setTablePageSize('.json_encode($fileName, JSON_THROW_ON_ERROR).', $event.target.value)',
            ], $options),
        ])];
    }

    public function copyButton(string $click, string $text): HtmlElement
    {
        return new HtmlElement('button', ['type' => 'button', 'class' => 'dfr-button', 'x-on:click' => $click], $text);
    }

    public function pageButton(string $fileName, int $page, string $text, bool $disabled): HtmlElement
    {
        return new HtmlElement('button', [
            'type' => 'button',
            'class' => 'dfr-button',
            'wire:click' => 'showTablePage('.json_encode($fileName, JSON_THROW_ON_ERROR).", $page)",
            'disabled' => $disabled,
        ], $text);
    }

    /**
     * @param  list<string>  $cells
     */
    public function row(array $cells, string $tag): HtmlElement
    {
        return new HtmlElement('tr', [], array_map(fn (string $cell) => new HtmlElement($tag, [], e($cell)), $cells));
    }
}
