<?php

namespace Modules\Course\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseModule;
use Modules\Course\Models\ModuleQuiz;
use Modules\Course\Services\XlsxReader;

/**
 * Import the VIBES Course 1 (Laser) quiz bank workbook into Assessment Tests:
 * one quiz per course module (M1–M11 → module positions 1–11) built from the
 * daily quiz sheets, plus a course-level Final Exam from the Final Exam sheet.
 *
 *   php artisan course:import-laser-quizzes
 *   php artisan course:import-laser-quizzes "/path/to/Quiz_Bank.xlsx"
 *
 * Idempotent: quizzes are matched per module / per course+title and questions
 * by their source ID, so re-running refreshes content without duplicating.
 */
class ImportLaserQuizBank extends Command
{
    protected $signature = 'course:import-laser-quizzes
        {path? : Path to the .xlsx (defaults to the workbook in the project root)}
        {--course-slug=advanced-laser-hair-removal-technician : Target course slug}
        {--pass=70 : Pass percentage for every imported quiz}
        {--present=20 : Random questions to present per attempt for module tests (0 = all)}';

    protected $description = 'Import the Laser quiz bank workbook into per-module Assessment Tests + Final Exam';

    /** Columns in each quiz sheet (row 4 is the header). */
    private const COLS = [
        'external_id' => 'A', 'module_no' => 'B', 'topic' => 'C', 'difficulty' => 'D',
        'bloom' => 'E', 'question' => 'F', 'option_a' => 'G', 'option_b' => 'H',
        'option_c' => 'I', 'option_d' => 'J', 'correct_option' => 'K', 'explanation' => 'L',
    ];

    public function handle(): int
    {
        $path = $this->argument('path') ?: base_path('VIBES_Course1 (Laser)_Quiz_Bank.xlsx');

        $course = Course::where('slug', $this->option('course-slug'))->first();
        if (! $course) {
            $this->error("Course not found for slug: {$this->option('course-slug')}");

            return self::FAILURE;
        }

        try {
            $reader = new XlsxReader($path);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $pass = (int) $this->option('pass');
        // Number of questions drawn at random from the bank per attempt (null = all).
        $present = (int) $this->option('present');
        $present = $present > 0 ? $present : null;

        // Gather all questions from the daily sheets, grouped by source module (M1..M11).
        $byModule = [];
        foreach ($reader->sheetNames() as $sheet) {
            if (! str_starts_with($sheet, 'Day ')) {
                continue;
            }
            foreach ($this->questionRows($reader->rows($sheet)) as $q) {
                $byModule[$q['module_no']][] = $q;
            }
        }

        $quizzes = 0;
        $questions = 0;

        DB::transaction(function () use ($course, $byModule, $reader, $pass, $present, &$quizzes, &$questions) {
            // One Assessment Test per module.
            foreach ($byModule as $moduleNo => $rows) {
                $position = (int) ltrim($moduleNo, 'Mm');
                $module = CourseModule::where('course_id', $course->id)->where('position', $position)->first();

                if (! $module) {
                    $this->warn("  • No module at position {$position} for {$moduleNo} — skipped (".count($rows).' questions)');
                    continue;
                }

                $quiz = ModuleQuiz::updateOrCreate(
                    ['course_module_id' => $module->id],
                    [
                        'course_id'       => $course->id,
                        'title'           => 'Assessment Test — '.$module->title,
                        'pass_percentage' => $pass,
                        'question_count'  => $present,
                        'is_published'    => true,
                    ]
                );

                $questions += $this->syncQuestions($quiz, $rows);
                $quizzes++;
                $this->line("  ✓ {$moduleNo} → \"{$module->title}\" (".count($rows).' questions)');
            }

            // Course-level Final Exam.
            $finalSheet = collect($reader->sheetNames())->first(fn ($s) => str_contains(strtolower($s), 'final'));
            if ($finalSheet) {
                $rows = $this->questionRows($reader->rows($finalSheet));

                $quiz = ModuleQuiz::updateOrCreate(
                    ['course_id' => $course->id, 'course_module_id' => null, 'title' => 'Final Exam — '.$course->title],
                    [
                        'pass_percentage'    => $pass,
                        'time_limit_minutes' => 90,
                        'is_published'       => true,
                    ]
                );

                $questions += $this->syncQuestions($quiz, $rows);
                $quizzes++;
                $this->line("  ✓ Final Exam (".count($rows).' questions)');
            }
        });

        $this->info("Done — {$quizzes} Assessment Tests, {$questions} questions imported for \"{$course->title}\".");

        return self::SUCCESS;
    }

    /**
     * Keep only true question rows (ID like M3-15 or FE-01) and map columns.
     *
     * @param  array<int, array<string, string>>  $rows
     * @return array<int, array<string, string>>
     */
    private function questionRows(array $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            $id = trim($row['A'] ?? '');
            if (! preg_match('/^(M\d+|FE)-\d+$/', $id)) {
                continue;
            }

            $mapped = [];
            foreach (self::COLS as $field => $col) {
                $mapped[$field] = trim($row[$col] ?? '');
            }
            $out[] = $mapped;
        }

        return $out;
    }

    /**
     * Replace a quiz's questions with the given rows (idempotent by external_id).
     *
     * @param  array<int, array<string, string>>  $rows
     */
    private function syncQuestions(ModuleQuiz $quiz, array $rows): int
    {
        $keep = [];
        $position = 1;

        foreach ($rows as $row) {
            $q = $quiz->questions()->updateOrCreate(
                ['external_id' => $row['external_id']],
                [
                    'module_no'      => $row['module_no'],
                    'topic'          => $row['topic'] ?: null,
                    'difficulty'     => $row['difficulty'] ?: null,
                    'bloom'          => $row['bloom'] ?: null,
                    'question'       => $row['question'],
                    'option_a'       => $row['option_a'],
                    'option_b'       => $row['option_b'],
                    'option_c'       => $row['option_c'],
                    'option_d'       => $row['option_d'],
                    'correct_option' => strtoupper($row['correct_option']),
                    'explanation'    => $row['explanation'] ?: null,
                    'position'       => $position++,
                ]
            );
            $keep[] = $q->id;
        }

        // Drop questions no longer present in the source.
        $quiz->questions()->whereNotIn('id', $keep)->delete();

        return count($keep);
    }
}
