<?php

namespace Modules\Course\database\seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Course\Models\ModuleQuiz;
use Modules\Course\Models\QuizQuestion;

class PublicAssessmentSetsSeeder extends Seeder
{
    /**
     * Run command:
     * php artisan db:seed --class="Modules\\Course\\database\\seeders\\PublicAssessmentSetsSeeder"
     *
     * Builds the "VIBES Randomized Assessment" — five ready-to-assign papers,
     * Sets A to E, of 30 questions each. Assign a different set to each batch to
     * discourage answer-sharing.
     *
     * The questions are drawn from the existing Course 1 (Laser) bank already in
     * the database. Each set is a fixed 30-question paper (re-numbered 1–30);
     * sets are deliberately different combinations, though some overlap is
     * unavoidable since 5 × 30 = 150 slots are drawn from a smaller pool.
     *
     * The draw uses a fixed seed, so the selection is reproducible: re-running
     * this seeder rebuilds the identical Sets A–E. It is idempotent — the five
     * Set quizzes (and their copied questions) are deleted and recreated on each
     * run, leaving no duplicates.
     */

    /** Course the public sets attach to (Course 1 — Laser). */
    private const COURSE_ID = 1;

    /** Number of sets and questions per set. */
    private const SETS = ['A', 'B', 'C', 'D', 'E'];

    private const QUESTIONS_PER_SET = 30;

    /** Fixed seed → reproducible, identical sets on every run. */
    private const SEED = 20260620;

    public function run(): void
    {
        $pool = $this->sourceQuestions();

        if (count($pool) < self::QUESTIONS_PER_SET) {
            $this->command?->warn(sprintf(
                '  • Only %d Laser questions available — need at least %d. Skipped.',
                count($pool),
                self::QUESTIONS_PER_SET
            ));

            return;
        }

        // Remove any previously-generated sets so the rebuild is clean. Matching
        // on the title prefix; cascade deletes the copied questions.
        ModuleQuiz::withTrashed()
            ->where('course_id', self::COURSE_ID)
            ->where('title', 'like', 'VIBES Randomized Assessment — Set %')
            ->get()
            ->each(fn (ModuleQuiz $quiz) => $quiz->forceDelete());

        // Seed the global RNG once so the whole A→E draw is one reproducible
        // stream. Each set draws 30 distinct questions; sets differ because the
        // stream advances, while cross-set overlap is allowed.
        mt_srand(self::SEED);

        DB::transaction(function () use ($pool) {
            foreach (self::SETS as $letter) {
                $this->createSet($letter, $this->pickDistinct($pool, self::QUESTIONS_PER_SET));
            }
        });

        // Restore non-deterministic randomness for anything later in the run.
        mt_srand();

        if (! app()->runningUnitTests()) {
            $this->command?->info(sprintf(
                '  ✓ VIBES Randomized Assessment — Sets %s seeded (%d questions each).',
                implode('/', self::SETS),
                self::QUESTIONS_PER_SET
            ));
        }
    }

    /**
     * The deduplicated Course 1 (Laser) question pool. Sources from every
     * existing Laser quiz except the generated public sets, and dedupes by
     * question text so the Final Exam's copies of module questions don't get
     * double weight.
     *
     * @return array<int, QuizQuestion>
     */
    private function sourceQuestions(): array
    {
        $sourceQuizIds = ModuleQuiz::where('course_id', self::COURSE_ID)
            ->where('title', 'not like', 'VIBES Randomized Assessment — Set %')
            ->pluck('id');

        $unique = [];

        QuizQuestion::whereIn('module_quiz_id', $sourceQuizIds)
            ->orderBy('id')
            ->get()
            ->each(function (QuizQuestion $q) use (&$unique) {
                $key = Str::lower(trim(preg_replace('/\s+/', ' ', $q->question)));
                $unique[$key] ??= $q;
            });

        return array_values($unique);
    }

    /**
     * Pick N distinct questions from the pool using the seeded RNG
     * (partial Fisher–Yates so only N swaps are drawn from the stream).
     *
     * @param  array<int, QuizQuestion>  $pool
     * @return array<int, QuizQuestion>
     */
    private function pickDistinct(array $pool, int $n): array
    {
        $n = min($n, count($pool));
        $last = count($pool) - 1;

        for ($i = 0; $i < $n; $i++) {
            $j = $i + (mt_rand() % ($last - $i + 1));
            [$pool[$i], $pool[$j]] = [$pool[$j], $pool[$i]];
        }

        return array_slice($pool, 0, $n);
    }

    /**
     * Persist one set: the quiz plus its 30 copied, re-numbered questions.
     *
     * @param  array<int, QuizQuestion>  $questions
     */
    private function createSet(string $letter, array $questions): void
    {
        $quiz = ModuleQuiz::create([
            'course_id'          => self::COURSE_ID,
            'course_module_id'   => null, // course-level — not tied to a module
            'title'              => "VIBES Randomized Assessment — Set {$letter}",
            'instructions'       => 'VIBES — Randomized Assessment ('.count($questions).' questions). '
                . 'Answer all questions. One mark each; no negative marking. '
                . 'Suggested time: 30 minutes. This is Set '.$letter.' — you have been '
                . 'assigned this set; do not switch sets.',
            'pass_percentage'    => 70,
            'time_limit_minutes' => 30,
            'question_count'     => null,  // present all 30, in fixed order
            'shuffle_questions'  => false, // a fixed, defined paper
            'shuffle_options'    => false,
            'is_published'       => true,
        ]);

        $position = 1;
        foreach ($questions as $source) {
            QuizQuestion::create([
                'module_quiz_id' => $quiz->id,
                'external_id'    => sprintf('%s-%02d', $letter, $position),
                'module_no'      => $source->module_no,
                'topic'          => $source->topic,
                'difficulty'     => $source->difficulty,
                'bloom'          => $source->bloom,
                'question'       => $source->question,
                'option_a'       => $source->option_a,
                'option_b'       => $source->option_b,
                'option_c'       => $source->option_c,
                'option_d'       => $source->option_d,
                'correct_option' => $source->correct_option,
                'explanation'    => $source->explanation,
                'position'       => $position,
            ]);
            $position++;
        }
    }
}
