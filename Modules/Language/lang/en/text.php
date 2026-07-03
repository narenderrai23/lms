<?php

return [

    'code' => 'Code',
    'code_hint' => 'Locale code, e.g. en, hi, bn.',
    'name' => 'Name',
    'native_name' => 'Native Name',
    'status' => 'Status',
    'active' => 'Active',
    'inactive' => 'Inactive',
    'sort_order' => 'Sort Order',

    'source' => 'Source',
    'target' => 'Target',
    'is_source' => 'Source language',
    'is_translation_target' => 'Auto-translate into this language',
    'flags_hint' => 'The source language is what assessment questions are authored in (only one). Marked target languages are the ones questions are automatically translated into. Active languages appear in the student preferred-language list.',

    'confirm_delete' => 'Delete this language?',

    'created_by' => 'Created By',
    'updated_at' => 'Updated At',
    'updated_by' => 'Updated By',
    'deleted_by' => 'Deleted By',
    'action' => 'Action',

    // Excel import / export
    'import' => 'Import',
    'export' => 'Export',
    'import_title' => 'Import languages (Excel / CSV)',
    'import_file' => 'Excel / CSV file',
    'import_button' => 'Import',
    'import_download_template' => 'Download Excel template',
    'import_success' => ':count language(s) imported successfully.',
    'import_failed_heading' => 'Import failed:',
    'import_help_intro' => 'Upload an Excel (.xlsx) or CSV file with one language per row. The first row must be the column headers. Existing languages are matched and updated by their code.',
    'import_help_required' => 'Required columns: code, name.',
    'import_help_optional' => 'Optional columns: native_name, is_source, is_translation_target (1/0), sort_order, status (1 = active, 0 = inactive).',
    'import_row' => 'Row :row:',
    'import_unreadable' => 'The uploaded file could not be read.',
    'import_no_rows' => 'The file has no data rows to import.',
    'import_missing_columns' => 'Missing required column(s): :cols.',
    'import_too_many' => 'Too many rows — a maximum of :max languages can be imported at once.',
    'import_duplicate_code' => 'Duplicate code ":code" appears more than once in the file.',
    'import_multiple_sources' => 'Only one language can be marked as the source (is_source).',

];
