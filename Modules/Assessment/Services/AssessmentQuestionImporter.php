<?php

namespace Modules\Assessment\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Assessment\Imports\QuestionsSheetImport;
use Modules\Assessment\Models\ModuleAssessment;

/**
 * Parses an uploaded Excel/CSV question bank and writes it to a quiz atomically:
 * every row is validated first and nothing is written unless ALL rows pass, so a
 * partial upload can never leave the bank half-populated.
 *
 * Extracted from the controller so the Livewire question manager and any other
 * caller share one implementation. Column mapping: question_text→question,
 * option_a..d, correct_answer→correct_option (A|B|C|D); optional topic, explanation.
 */
class AssessmentQuestionImporter
{
    /** @var array<int, string> */
    public const IMPORT_REQUIRED = ['question_text', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_answer'];

    /** @var array<int, string> */
    public const IMPORT_OPTIONAL = ['topic', 'explanation'];

    /** Hard cap on rows per upload, to keep the request bounded. */
    public const IMPORT_MAX_ROWS = 1000;

    /**
     * Import questions from an uploaded file into $quiz.
     *
     * @param  mixed  $file  an UploadedFile / path Excel::toArray() can read
     * @return array{count: int, errors: array<int, string>} errors empty on success
     */
    public function import(ModuleAssessment $quiz, mixed $file): array
    {
        try {
            $sheets = Excel::toArray(new QuestionsSheetImport, $file);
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
                'question_text' => $value('question_text'),
                'option_a' => $value('option_a'),
                'option_b' => $value('option_b'),
                'option_c' => $value('option_c'),
                'option_d' => $value('option_d'),
                'correct_answer' => strtoupper((string) $value('correct_answer')),
                'topic' => $value('topic'),
                'explanation' => $value('explanation'),
            ];

            $validator = Validator::make($row, $this->rowRules());

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $message) {
                    $errors[] = __('course::text.import_row', ['row' => $line]).' '.$message;
                }

                continue;
            }

            $valid = $validator->validated();
            $rows[] = [
                'question' => $valid['question_text'],
                'option_a' => $valid['option_a'],
                'option_b' => $valid['option_b'],
                'option_c' => $valid['option_c'],
                'option_d' => $valid['option_d'],
                'correct_option' => $valid['correct_answer'],
                'topic' => $valid['topic'] ?? null,
                'explanation' => $valid['explanation'] ?? null,
            ];
        }

        if (empty($rows) && empty($errors)) {
            return ['count' => 0, 'errors' => [__('course::text.import_no_rows')]];
        }

        // Atomic write — abort entirely if any row was invalid.
        if (! empty($errors)) {
            return ['count' => 0, 'errors' => $errors];
        }

        DB::transaction(function () use ($rows, $quiz) {
            $position = (int) $quiz->questions()->max('position');

            foreach ($rows as $row) {
                $row['position'] = ++$position;
                $quiz->questions()->create($row);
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
            'question_text' => ['required', 'string'],
            'option_a' => ['required', 'string'],
            'option_b' => ['required', 'string'],
            'option_c' => ['required', 'string'],
            'option_d' => ['required', 'string'],
            'correct_answer' => ['required', 'in:A,B,C,D'],
            'topic' => ['nullable', 'string', 'max:255'],
            'explanation' => ['nullable', 'string'],
        ];
    }
}
