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
                            {--skip-translated : Do not queue questions already fully translated into every target locale (ignored with --force)}
                            {--failed : Only re-queue questions that have a failed translation (retry failures)}
                            {--force : Re-translate even up-to-date / admin-edited translations}';

    protected $description = 'Queue automatic translation of Assessment Test questions into the configured languages.';

    public function handle(): int
    {
        if (! config('assessment.translation.enabled', true)) {
            $this->warn('Translation is disabled (assessment.translation.enabled=false). Nothing queued.');

            return self::SUCCESS;
        }

        $force = (bool) $this->option('force');
        // --force re-translates everything, so skipping "already translated" makes
        // no sense together — force wins.
        $skipTranslated = (bool) $this->option('skip-translated') && ! $force;
        // --failed retries only questions with a failed translation. A non-forced
        // job already re-attempts any locale that isn't "done", so it retries just
        // the failures (and leaves the done ones alone).
        $failedOnly = (bool) $this->option('failed');

        $targets = (array) config('assessment.translation.locales', []);

        $query = AssessmentQuestion::query();

        if ($quizId = $this->option('quiz')) {
            $query->where('module_assessment_id', (int) $quizId);
        }

        // Both --skip-translated and --failed inspect each question's translations,
        // so load the full row (sourceHash needs the source columns) + the
        // translations relation. Otherwise the id alone is enough to dispatch.
        ($skipTranslated || $failedOnly) ? $query->with('translations') : $query->select('id');

        $count = 0;
        $skipped = 0;

        $query->chunkById(200, function ($questions) use ($force, $skipTranslated, $failedOnly, $targets, &$count, &$skipped) {
            foreach ($questions as $question) {
                if ($failedOnly && ! $this->hasFailedTranslation($question, $targets)) {
                    $skipped++;

                    continue;
                }

                if ($skipTranslated && $this->alreadyTranslated($question, $targets)) {
                    $skipped++;

                    continue;
                }

                TranslateAssessmentQuestion::dispatch($question->id, null, $force);
                $count++;
            }
        });

        $locales = implode(', ', $targets);
        $mode = $failedOnly ? 'failed-only retry ' : '';
        $this->info("Queued {$mode}translation for {$count} question(s) → [{$locales}] using the '"
            .config('assessment.translation.driver')."' driver.");

        if ($failedOnly) {
            $this->info("Skipped {$skipped} question(s) with no failed translation.");
        } elseif ($skipTranslated) {
            $this->info("Skipped {$skipped} already-translated question(s).");
        }

        return self::SUCCESS;
    }

    /**
     * True when every configured target locale already has a translation the
     * (non-forced) job would leave untouched — i.e. up to date (status "done" and
     * the source hash still matches) or protected because an admin hand-edited it.
     * Mirrors the per-locale skip rules in {@see TranslateAssessmentQuestion}.
     *
     * @param  array<int, string>  $targets
     */
    /**
     * True when at least one configured target locale's translation is in the
     * "failed" state, so a retry has something to redo. A non-forced
     * {@see TranslateAssessmentQuestion} re-attempts every non-"done" locale, so
     * dispatching such a question retries exactly the failed locales.
     *
     * @param  array<int, string>  $targets
     */
    private function hasFailedTranslation(AssessmentQuestion $question, array $targets): bool
    {
        foreach ($targets as $locale) {
            $t = $question->translationFor($locale);

            if ($t && $t->status === 'failed') {
                return true;
            }
        }

        return false;
    }

    private function alreadyTranslated(AssessmentQuestion $question, array $targets): bool
    {
        if (empty($targets)) {
            return false; // nothing to translate into — never treat as "done"
        }

        $hash = $question->sourceHash();

        foreach ($targets as $locale) {
            $t = $question->translationFor($locale);

            $done = $t && (
                $t->edited_by_admin
                || ($t->status === 'done' && $t->source_hash === $hash)
            );

            if (! $done) {
                return false;
            }
        }

        return true;
    }
}
