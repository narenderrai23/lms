<?php

namespace Modules\Course\Imports;

use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Marker import used with Excel::toArray() so the first sheet row is treated as
 * the header. Maatwebsite slugs the headings (e.g. "Module Title" → "module_title"),
 * which lines the columns up with the importer's keys. The FaqImporter does the
 * per-row validation and atomic insert itself.
 */
class FaqSheetImport implements WithHeadingRow {}
