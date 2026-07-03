<?php

namespace Modules\Course\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Course\Imports\FaqSheetImport;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseModule;

/**
 * Parses an uploaded Excel/CSV FAQ list and writes it to a course atomically:
 * every row is validated first and nothing is written unless ALL rows pass, so a
 * partial upload can never leave the course FAQ half-populated.
 *
 * Each row becomes a typed-text "faq" content item (source = text). Column
 * mapping: question→title, answer→body; optional module (matched by title,
 * defaulting to the course's first module when blank) and release_day.
 */
class FaqImporter
{
    /** @var array<int, string> */
    public const IMPORT_REQUIRED = ['question', 'answer'];

    /** @var array<int, string> */
    public const IMPORT_OPTIONAL = ['module', 'release_day'];

    /** Hard cap on rows per upload, to keep the request bounded. */
    public const IMPORT_MAX_ROWS = 1000;

    /** Body column length cap — mirrors CourseContentWriter::requireBody(). */
    private const ANSWER_MAX = 20000;

    /**
     * Import FAQ rows from an uploaded file into $course.
     *
     * @param  mixed  $file  an UploadedFile / path Excel::toArray() can read
     * @return array{count: int, errors: array<int, string>} errors empty on success
     */
    public function import(Course $course, mixed $file): array
    {
        $course->loadMissing('modules');

        if ($course->modules->isEmpty()) {
            return ['count' => 0, 'errors' => [__('course::text.faq_import_no_modules')]];
        }

        // Modules keyed by a normalised title, plus the fallback first module.
        $modulesByTitle = $course->modules->keyBy(
            static fn (CourseModule $m) => mb_strtolower(trim((string) $m->title))
        );
        $firstModule = $course->modules->sortBy('position')->first();

        try {
            $sheets = Excel::toArray(new FaqSheetImport, $file);
        } catch (\Throwable $e) {
            report($e);

            return ['count' => 0, 'errors' => [__('course::text.import_unreadable')]];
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
            return ['count' => 0, 'errors' => [__('course::text.import_no_rows')]];
        }

        $missing = array_diff(self::IMPORT_REQUIRED, array_keys($records->first()));
        if (! empty($missing)) {
            return ['count' => 0, 'errors' => [
                __('course::text.import_missing_columns', ['cols' => implode(', ', $missing)]),
            ]];
        }

        $rows = [];
        $errors = [];
        $line = 1; // header row is line 1

        foreach ($records as $record) {
            $line++;

            // Skip blank lines (spreadsheets often carry trailing empties).
            if (count(array_filter($record, static fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            if (count($rows) >= self::IMPORT_MAX_ROWS) {
                $errors[] = __('course::text.import_too_many', ['max' => self::IMPORT_MAX_ROWS]);
                break;
            }

            $value = static fn (string $col) => isset($record[$col]) ? trim((string) $record[$col]) : null;

            $row = [
                'question' => $value('question'),
                'answer' => $value('answer'),
                'module' => $value('module'),
                'release_day' => $value('release_day'),
            ];

            $validator = Validator::make($row, $this->rowRules());

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $message) {
                    $errors[] = __('course::text.import_row', ['row' => $line]).' '.$message;
                }

                continue;
            }

            $valid = $validator->validated();

            // Resolve the target module: an explicit title must match; blank
            // falls back to the course's first module.
            $moduleTitle = trim((string) ($valid['module'] ?? ''));
            if ($moduleTitle === '') {
                $module = $firstModule;
            } else {
                $module = $modulesByTitle[mb_strtolower($moduleTitle)] ?? null;
                if (! $module) {
                    $errors[] = __('course::text.import_row', ['row' => $line]).' '
                        .__('course::text.faq_import_module_unknown', ['module' => $moduleTitle]);

                    continue;
                }
            }

            $rows[] = [
                'module_id' => $module->id,
                'title' => $valid['question'],
                'body' => $valid['answer'],
                'release_day' => (int) (($valid['release_day'] ?? null) ?: 1),
            ];
        }

        if (empty($rows) && empty($errors)) {
            return ['count' => 0, 'errors' => [__('course::text.import_no_rows')]];
        }

        // Atomic write — abort entirely if any row was invalid.
        if (! empty($errors)) {
            return ['count' => 0, 'errors' => $errors];
        }

        DB::transaction(function () use ($rows, $course) {
            // Next position per module, seeded from the current max so imported
            // items append after existing content and keep a stable order.
            $positions = [];
            $language = $course->language_default ?? 'en';

            foreach ($rows as $row) {
                $moduleId = $row['module_id'];
                if (! isset($positions[$moduleId])) {
                    $positions[$moduleId] = (int) CourseModule::find($moduleId)?->contents()->max('position');
                }

                CourseModule::find($moduleId)->contents()->create([
                    'title' => $row['title'],
                    'type' => 'faq',
                    'source' => 'text',
                    'body' => $row['body'],
                    'storage_disk' => 'local',
                    'storage_path' => null,
                    'position' => ++$positions[$moduleId],
                    'release_day' => $row['release_day'],
                    'language' => $language,
                ]);
            }
        });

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
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:'.self::ANSWER_MAX],
            'module' => ['nullable', 'string', 'max:255'],
            'release_day' => ['nullable', 'integer', 'min:1', 'max:3650'],
        ];
    }
}
