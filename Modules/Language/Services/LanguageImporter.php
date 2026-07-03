<?php

namespace Modules\Language\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Language\Imports\LanguageSheetImport;
use Modules\Language\Models\Language;

/**
 * Parses an uploaded Excel/CSV language list and upserts it atomically: every row
 * is validated first and nothing is written unless ALL rows pass, so a partial
 * upload can never leave the languages table half-updated.
 *
 * Rows are matched by `code` (the unique locale key) — an existing language is
 * updated in place, a new code is created. Only one row may be flagged as the
 * source language; the flag is cleared on every other language after the upsert.
 */
class LanguageImporter
{
    /** @var array<int, string> */
    public const IMPORT_REQUIRED = ['code', 'name'];

    /** @var array<int, string> */
    public const IMPORT_OPTIONAL = ['native_name', 'is_source', 'is_translation_target', 'sort_order', 'status'];

    /** Hard cap on rows per upload, to keep the request bounded. */
    public const IMPORT_MAX_ROWS = 1000;

    /**
     * Import languages from an uploaded file.
     *
     * @param  mixed  $file  an UploadedFile / path Excel::toArray() can read
     * @return array{count: int, errors: array<int, string>} errors empty on success
     */
    public function import(mixed $file): array
    {
        try {
            $sheets = Excel::toArray(new LanguageSheetImport, $file);
        } catch (\Throwable $e) {
            report($e);

            return ['count' => 0, 'errors' => [__('language::text.import_unreadable')]];
        }

        // Read the first sheet as heading-keyed rows, normalising header keys.
        $records = collect($sheets[0] ?? [])->map(static function ($record) {
            $normalised = [];
            foreach ($record as $key => $val) {
                $normalised[strtolower(trim((string) $key))] = is_string($val) ? trim($val) : $val;
            }

            return $normalised;
        });

        if ($records->isEmpty()) {
            return ['count' => 0, 'errors' => [__('language::text.import_no_rows')]];
        }

        $missing = array_diff(self::IMPORT_REQUIRED, array_keys($records->first()));
        if (! empty($missing)) {
            return ['count' => 0, 'errors' => [
                __('language::text.import_missing_columns', ['cols' => implode(', ', $missing)]),
            ]];
        }

        $rows = [];
        $errors = [];
        $seenCodes = [];
        $sourceCount = 0;
        $sourceCode = null;
        $line = 1; // header row is line 1

        foreach ($records as $record) {
            $line++;

            // Skip blank lines (spreadsheets often carry trailing empties).
            if (count(array_filter($record, static fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            if (count($rows) >= self::IMPORT_MAX_ROWS) {
                $errors[] = __('language::text.import_too_many', ['max' => self::IMPORT_MAX_ROWS]);
                break;
            }

            $value = static fn (string $col) => isset($record[$col]) ? trim((string) $record[$col]) : null;

            $row = [
                'code' => $value('code') !== null ? strtolower($value('code')) : null,
                'name' => $value('name'),
                'native_name' => $value('native_name'),
                'sort_order' => $value('sort_order'),
                'status' => $value('status'),
            ];

            $validator = Validator::make($row, $this->rowRules());

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $message) {
                    $errors[] = __('language::text.import_row', ['row' => $line]).' '.$message;
                }

                continue;
            }

            $valid = $validator->validated();
            $code = $valid['code'];

            // Duplicate codes within the same file would fight each other on upsert.
            if (isset($seenCodes[$code])) {
                $errors[] = __('language::text.import_row', ['row' => $line]).' '
                    .__('language::text.import_duplicate_code', ['code' => $code]);

                continue;
            }
            $seenCodes[$code] = true;

            $isSource = $this->toBool($record['is_source'] ?? null);
            if ($isSource) {
                $sourceCount++;
                $sourceCode = $code;
            }

            $rows[] = [
                'code' => $code,
                'name' => $valid['name'],
                'native_name' => $valid['native_name'] ?: null,
                'is_source' => $isSource,
                'is_translation_target' => $this->toBool($record['is_translation_target'] ?? null),
                'sort_order' => (int) ($valid['sort_order'] ?? 0),
                'status' => isset($valid['status']) && $valid['status'] !== null ? (int) $valid['status'] : 1,
            ];
        }

        // At most one language may be the source (assessment authoring language).
        if ($sourceCount > 1) {
            $errors[] = __('language::text.import_multiple_sources');
        }

        if (empty($rows) && empty($errors)) {
            return ['count' => 0, 'errors' => [__('language::text.import_no_rows')]];
        }

        // Atomic write — abort entirely if any row was invalid.
        if (! empty($errors)) {
            return ['count' => 0, 'errors' => $errors];
        }

        DB::transaction(function () use ($rows, $sourceCode) {
            foreach ($rows as $row) {
                Language::updateOrCreate(
                    ['code' => $row['code']],
                    [
                        'name' => $row['name'],
                        'native_name' => $row['native_name'],
                        'is_source' => $row['is_source'],
                        'is_translation_target' => $row['is_translation_target'],
                        'sort_order' => $row['sort_order'],
                        'status' => $row['status'],
                    ]
                );
            }

            // Keep a single source language: clear the flag on every other row.
            if ($sourceCode !== null) {
                Language::where('code', '!=', $sourceCode)->where('is_source', true)->update(['is_source' => false]);
            }
        });

        // The single-source cleanup is a query-builder update (no model events),
        // so bust the cached language lookup explicitly.
        Cache::forget('languages.lookup');

        return ['count' => count($rows), 'errors' => []];
    }

    /**
     * Validation rules for a single imported row.
     *
     * @return array<string, array<int, string>>
     */
    private function rowRules(): array
    {
        return [
            'code' => ['required', 'string', 'max:10', 'alpha_dash'],
            'name' => ['required', 'string', 'max:191'],
            'native_name' => ['nullable', 'string', 'max:191'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', 'in:0,1'],
        ];
    }

    /**
     * Lenient truthiness for spreadsheet flag cells (1/true/yes/y/on/active).
     */
    private function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'y', 'on', 'active'], true);
    }
}
