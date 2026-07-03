<?php

namespace Modules\Language\Imports;

use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Marker import used with Excel::toArray() so the first sheet row is treated as
 * the header. Maatwebsite slugs the headings (e.g. "Native Name" → "native_name"),
 * which lines the columns up with the importer's keys. The LanguageImporter does
 * the per-row validation and atomic upsert itself.
 */
class LanguageSheetImport implements WithHeadingRow
{
}
