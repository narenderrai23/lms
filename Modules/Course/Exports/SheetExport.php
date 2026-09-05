<?php

namespace Modules\Course\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;

/**
 * A simple headed sheet — the caller supplies the heading row and the data rows,
 * so this one class serves the FAQ export, the downloadable templates and every
 * admin report export.
 *
 * WithStrictNullComparison is not optional here. PhpSpreadsheet's
 * Worksheet::fromArray() skips a cell when `$cellValue != $nullValue`, and that
 * loose comparison against null is true for 0, '0', '' and false — so without
 * this concern every genuine zero in a report (0% progress, 0 videos watched, 0
 * modules complete) is written as an empty cell and reads as missing data rather
 * than as a real, meaningful zero.
 */
class SheetExport implements FromCollection, WithHeadings, WithStrictNullComparison
{
    /**
     * @param  array<int, string>  $headings
     * @param  Collection<int, array<int, mixed>>  $rows
     */
    public function __construct(
        private readonly array $headings,
        private readonly Collection $rows,
    ) {
    }

    public function headings(): array
    {
        return $this->headings;
    }

    public function collection(): Collection
    {
        return $this->rows;
    }
}
