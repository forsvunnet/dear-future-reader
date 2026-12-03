<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

use DOMDocument;
use DOMElement;
use Generator;
use RuntimeException;
use XMLReader;
use ZipArchive;

/**
 * Reads the rows of the first sheet of an XLSX file one at a time.
 * A cell shows the value that the file stores, so a date shows as the number that Excel uses for it.
 * Empty cells between two cells become empty strings. Rows with no cells are skipped.
 */
class ReadXlsxRows
{
    /**
     * @return Generator<int, list<string>>
     */
    public function __invoke(string $path): Generator
    {
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException("$path is not an XLSX file.");
        }

        try {
            $strings = $this->sharedStrings($zip);
            $sheet = $this->open($zip, $this->firstSheetPath($zip));

            while ($sheet->read()) {
                if ($sheet->nodeType !== XMLReader::ELEMENT || $sheet->localName !== 'row' || $sheet->isEmptyElement) {
                    continue;
                }

                $row = $this->row($sheet, $strings);

                if ($row !== []) {
                    yield $row;
                }
            }
        } finally {
            $zip->close();
        }
    }

    /**
     * The path in the zip of the first sheet in the workbook. The order of the sheet files can differ from the order of the tabs.
     */
    public function firstSheetPath(ZipArchive $zip): string
    {
        $workbook = $this->load($zip, 'xl/workbook.xml');
        $relations = $this->load($zip, 'xl/_rels/workbook.xml.rels');
        $sheet = $workbook->getElementsByTagNameNS('*', 'sheet')->item(0);

        if ($sheet === null) {
            throw new RuntimeException('The XLSX file has no sheet.');
        }

        $id = $sheet->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id');

        foreach ($relations->getElementsByTagNameNS('*', 'Relationship') as $relation) {
            if ($relation->getAttribute('Id') !== $id) {
                continue;
            }

            // A target is relative to the xl folder, or absolute from the root of the zip.
            $target = $relation->getAttribute('Target');

            return str_starts_with($target, '/') ? substr($target, 1) : "xl/$target";
        }

        throw new RuntimeException('The XLSX file has no path for its first sheet.');
    }

    /**
     * The text of each shared string, in the order that the cells point to them.
     * ponytail: all shared strings are in memory. A sheet with millions of different texts needs a lot of memory.
     *
     * @return list<string>
     */
    public function sharedStrings(ZipArchive $zip): array
    {
        if ($zip->locateName('xl/sharedStrings.xml') === false) {
            return [];
        }

        $reader = $this->open($zip, 'xl/sharedStrings.xml');
        $strings = [];

        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'si') {
                $strings[] = $this->text($this->expand($reader));
            }
        }

        return $strings;
    }

    /**
     * Reads the cells of the row that the reader is on. Each cell goes in the column that its reference names.
     *
     * @param  list<string>  $strings
     * @return list<string>  The cells, or an empty list when all cells are empty.
     */
    public function row(XMLReader $sheet, array $strings): array
    {
        $cells = [];

        while ($sheet->read() && ! ($sheet->nodeType === XMLReader::END_ELEMENT && $sheet->localName === 'row')) {
            if ($sheet->nodeType !== XMLReader::ELEMENT || $sheet->localName !== 'c') {
                continue;
            }

            $cell = $this->expand($sheet);
            $reference = $cell->getAttribute('r');
            $column = $reference === '' ? count($cells) : $this->column($reference);
            $cells[$column] = $this->value($cell, $strings);
        }

        if ($cells === [] || implode('', $cells) === '') {
            return [];
        }

        return array_map(fn (int $column) => $cells[$column] ?? '', range(0, max(array_keys($cells))));
    }

    /**
     * @param  list<string>  $strings
     */
    public function value(DOMElement $cell, array $strings): string
    {
        $value = $cell->getElementsByTagNameNS('*', 'v')->item(0)->textContent ?? '';

        return match ($cell->getAttribute('t')) {
            's' => $strings[(int) $value] ?? '',
            'inlineStr' => $this->text($cell),
            'b' => $value === '1' ? 'TRUE' : 'FALSE',
            default => $value,
        };
    }

    /**
     * The index of the column of a cell reference, like 2 for "C7".
     */
    public function column(string $reference): int
    {
        $letters = strtoupper((string) preg_replace('/[^A-Za-z]/', '', $reference));
        $index = 0;

        foreach (str_split($letters) as $letter) {
            $index = $index * 26 + ord($letter) - ord('A') + 1;
        }

        return max(0, $index - 1);
    }

    /**
     * The text of a string item. A string can have runs with their own format. The phonetic hint of a run is not part of the text.
     */
    public function text(DOMElement $item): string
    {
        $text = '';

        foreach ($item->getElementsByTagNameNS('*', 't') as $part) {
            if ($part->parentNode?->localName !== 'rPh') {
                $text .= $part->textContent;
            }
        }

        return $text;
    }

    // A zip stream reads each part without a path, so a "#" in the file name cannot break it.
    public function open(ZipArchive $zip, string $name): XMLReader
    {
        $stream = $zip->getStream($name);

        if ($stream === false) {
            throw new RuntimeException("The XLSX file has no $name.");
        }

        return XMLReader::fromStream($stream);
    }

    public function load(ZipArchive $zip, string $name): DOMDocument
    {
        $xml = $zip->getFromName($name);
        $document = new DOMDocument;

        if ($xml === false || ! @$document->loadXML($xml)) {
            throw new RuntimeException("The XLSX file has no valid $name.");
        }

        return $document;
    }

    public function expand(XMLReader $reader): DOMElement
    {
        $node = $reader->expand();

        if (! $node instanceof DOMElement) {
            throw new RuntimeException('The XLSX file has XML that cannot be read.');
        }

        return $node;
    }
}
