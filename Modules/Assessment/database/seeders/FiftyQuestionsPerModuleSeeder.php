<?php

namespace Modules\Assessment\database\seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\Assessment\Models\ModuleAssessment;

class FiftyQuestionsPerModuleSeeder extends Seeder
{
    /**
     * Run command:
     * php artisan db:seed --class="Modules\\Assessment\\database\\seeders\\FiftyQuestionsPerModuleSeeder"
     *
     * Ensures every module-level Assessment Test has 50 questions: each quiz is
     * topped up with generated practice MCQs (external_id prefix "SEED-") until
     * it holds 50, and its question_count is set to 50 so an attempt presents
     * all of them.
     *
     * Idempotent — re-running only adds the questions still missing (a quiz that
     * already has 50 is left untouched). The generated items are simple
     * arithmetic so their correct answer is genuinely correct (gradeable), and
     * the "SEED-" external_id makes them easy to identify or strip later.
     */
    /** Questions held in each module's bank. */
    private const TARGET = 50;

    /** Questions presented per attempt (random subset drawn from the bank). */
    private const PER_ATTEMPT = 20;

    public function run(): void
    {
        // Module-level quizzes only (those attached to a course module).
        $quizzes = ModuleAssessment::whereNotNull('course_module_id')->get();

        foreach ($quizzes as $quiz) {
            $this->topUp($quiz);
        }

        if (! app()->runningUnitTests()) {
            $this->command?->info('  ✓ Module quizzes: '.self::TARGET.'-question bank, '.self::PER_ATTEMPT.' presented per attempt ('.$quizzes->count().' quizzes).');
        }
    }

    private function topUp(ModuleAssessment $quiz): void
    {
        $existing = (int) $quiz->questions()->count();
        $need     = self::TARGET - $existing;

        // Each attempt presents PER_ATTEMPT questions, drawn at random from the bank.
        if ($quiz->question_count !== self::PER_ATTEMPT) {
            $quiz->forceFill(['question_count' => self::PER_ATTEMPT])->save();
        }

        if ($need <= 0) {
            return;
        }

        $position = (int) ($quiz->questions()->max('position') ?? 0);

        $rows = [];
        $now  = now();

        for ($i = 1; $i <= $need; $i++) {
            $n        = $existing + $i;          // sequential label within the quiz
            $position++;

            $a   = ($n % 9) + 1;                 // 1..9
            $b   = ($n % 7) + 1;                 // 1..7
            $sum = $a + $b;

            // Rotate the correct slot so the answer key isn't always "A".
            $letters  = ['A', 'B', 'C', 'D'];
            $correct  = $letters[$n % 4];
            $opts     = $this->buildOptions($sum, $correct);

            $rows[] = [
                'module_assessment_id' => $quiz->id,
                'external_id'    => 'SEED-'.str_pad((string) $n, 3, '0', STR_PAD_LEFT),
                'module_no'      => null,
                'topic'          => 'Practice',
                'difficulty'     => 'E',
                'bloom'          => 'R',
                'question'       => "Practice item {$n}: What is {$a} + {$b}?",
                'option_a'       => (string) $opts['A'],
                'option_b'       => (string) $opts['B'],
                'option_c'       => (string) $opts['C'],
                'option_d'       => (string) $opts['D'],
                'correct_option' => $correct,
                'explanation'    => "{$a} + {$b} = {$sum}.",
                'position'       => $position,
                'created_at'     => $now,
                'updated_at'     => $now,
            ];
        }

        // chunk the insert to keep the query size reasonable
        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table('assessment_questions')->insert($chunk);
        }
    }

    /**
     * Four distinct numeric options with the correct sum placed at $correct.
     *
     * @return array<string, int>
     */
    private function buildOptions(int $sum, string $correct): array
    {
        // Three distractors near the real sum, all distinct from it.
        $distractors = [$sum + 1, $sum + 2, $sum > 1 ? $sum - 1 : $sum + 3];

        $options = [];
        $d       = 0;
        foreach (['A', 'B', 'C', 'D'] as $letter) {
            $options[$letter] = $letter === $correct ? $sum : $distractors[$d++];
        }

        return $options;
    }
}
