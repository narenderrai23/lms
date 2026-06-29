<?php

namespace Modules\Assessment\Imports;

use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Marker import used with Excel::toArray() so the first sheet row is treated as
 * the header. Maatwebsite slugs the headings (e.g. "Question Text" →
 * "question_text"), which lines the columns up with the importer's keys. The
 * controller does the per-row validation and atomic insert itself.
 */
class QuestionsSheetImport implements WithHeadingRow
{
}
