<?php

namespace Modules\Assessment\Console\Commands;

use Illuminate\Console\Command;
use Modules\Assessment\Jobs\TranslateAssessmentQuestion;
use Modules\Assessment\Models\AssessmentQuestion;

/**
 * Backfill translations for the existing English question bank — e.g. after
 * enabling the feature, or to re-run everything through a newly configured
 * provider. Enqueues one {@see TranslateAssessmentQuestion} per question.
 */
class TranslateQuestionsCommand extends Command
{
    protected $signature = 'assessment:translate-questions
                            {--quiz= : Limit to a single quiz (module_assessment id)}
                            {--force : Re-translate even up-to-date / admin-edited translations}';

    protected $description = 'Queue automatic translation of Assessment Test questions into the configured languages.';

    public function handle(): int
    {
        if (! config('assessment.translation.enabled', true)) {
            $this->warn('Translation is disabled (assessment.translation.enabled=false). Nothing queued.');

            return self::SUCCESS;
        }

        $force = (bool) $this->option('force');

        $query = AssessmentQuestion::query();

        if ($quizId = $this->option('quiz')) {
            $query->where('module_assessment_id', (int) $quizId);
        }

        $count = 0;

        $query->select('id')->chunkById(200, function ($questions) use ($force, &$count) {
            foreach ($questions as $question) {
                TranslateAssessmentQuestion::dispatch($question->id, null, $force);
                $count++;
            }
        });

        $locales = implode(', ', (array) config('assessment.translation.locales', []));
        $this->info("Queued translation for {$count} question(s) → [{$locales}] using the '"
            .config('assessment.translation.driver')."' driver.");

        return self::SUCCESS;
    }
}
