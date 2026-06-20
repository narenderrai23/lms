<?php

namespace Modules\Course\Services;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Minimal read-only XLSX parser (zip + XML), so we can import spreadsheets
 * without pulling in phpoffice/phpspreadsheet. Resolves shared strings and
 * returns each row as a map of column-letter => value.
 */
class XlsxReader
{
    private const MAIN = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    private ZipArchive $zip;

    /** @var array<int, string> */
    private array $sharedStrings = [];

    /** @var array<string, string> sheet name => zip entry path */
    private array $sheets = [];

    public function __construct(string $path)
    {
        if (! is_file($path)) {
            throw new RuntimeException("XLSX file not found: {$path}");
        }

        $this->zip = new ZipArchive;
        if ($this->zip->open($path) !== true) {
            throw new RuntimeException("Could not open XLSX file: {$path}");
        }

        $this->loadSharedStrings();
        $this->loadSheets();
    }

    /**
     * @return array<int, string>
     */
    public function sheetNames(): array
    {
        return array_keys($this->sheets);
    }

    public function hasSheet(string $name): bool
    {
        return isset($this->sheets[$name]);
    }

    /**
     * Rows for a sheet, each keyed by column letter (A, B, …). Empty cells are
     * omitted from the row map.
     *
     * @return array<int, array<string, string>>
     */
    public function rows(string $sheetName): array
    {
        $path = $this->sheets[$sheetName] ?? throw new RuntimeException("Sheet not found: {$sheetName}");
        $xml = $this->xml($path);

        $rows = [];
        foreach ($xml->children(self::MAIN)->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $c) {
                $ref = (string) $c->attributes()['r'];
                $col = preg_replace('/\d+/', '', $ref);
                $type = (string) ($c->attributes()['t'] ?? '');

                if ($type === 's') {
                    $value = $this->sharedStrings[(int) $c->v] ?? '';
                } elseif ($type === 'inlineStr') {
                    $value = $this->collectText($c);
                } else {
                    $value = (string) $c->v;
                }

                if ($value !== '') {
                    $cells[$col] = $value;
                }
            }
            $rows[] = $cells;
        }

        return $rows;
    }

    private function loadSharedStrings(): void
    {
        $raw = $this->zip->getFromName('xl/sharedStrings.xml');
        if ($raw === false) {
            return;
        }

        foreach (simplexml_load_string($raw)->children(self::MAIN) as $si) {
            $this->sharedStrings[] = $this->collectText($si);
        }
    }

    private function loadSheets(): void
    {
        $wb = $this->xml('xl/workbook.xml');
        $rels = $this->xml('xl/_rels/workbook.xml.rels');

        $targets = [];
        foreach ($rels->children() as $rel) {
            $targets[(string) $rel->attributes()['Id']] = (string) $rel->attributes()['Target'];
        }

        foreach ($wb->children(self::MAIN)->sheets->sheet as $sheet) {
            $name = (string) $sheet->attributes()['name'];
            $rid = (string) $sheet->attributes(self::REL)['id'];
            $target = $targets[$rid] ?? null;

            if ($target === null) {
                continue;
            }

            $this->sheets[$name] = str_starts_with($target, 'xl/') ? $target : 'xl/'.ltrim($target, '/');
        }
    }

    /**
     * Concatenate every <t> text node under an element (handles rich-text runs).
     */
    private function collectText(SimpleXMLElement $node): string
    {
        $text = '';
        foreach ($node->xpath('.//*[local-name()="t"]') as $t) {
            $text .= (string) $t;
        }

        return $text;
    }

    private function xml(string $entry): SimpleXMLElement
    {
        $raw = $this->zip->getFromName($entry);
        if ($raw === false) {
            throw new RuntimeException("Missing zip entry: {$entry}");
        }

        return simplexml_load_string($raw);
    }
}
