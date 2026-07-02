<?php

namespace Modules\Assessment\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Modules\Assessment\Models\AssessmentQuestion;
use Modules\Assessment\Observers\AssessmentQuestionObserver;
use Modules\Assessment\Services\Translation\Translator;
use Throwable;

/**
 * Translate one question into every configured target locale, off the request.
 *
 * Idempotent: a locale is skipped when it is already up to date (status "done"
 * with a matching source hash) or has been hand-edited by an admin — unless
 * $force is set, which re-translates and replaces a manual edit. Dispatched from
 * {@see AssessmentQuestionObserver} on create and
 * on any English-content edit.
 */
class TranslateAssessmentQuestion implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Retry a couple of times to ride out transient provider/API hiccups. */
    public int $tries = 3;

    public int $timeout = 300;

    /** @param array<int, string>|null $locales null = every configured target locale */
    public function __construct(
        public int $questionId,
        public ?array $locales = null,
        public bool $force = false,
    ) {}

    public function handle(Translator $translator): void
    {
        if (! config('assessment.translation.enabled', true)) {
            return;
        }

        $question = AssessmentQuestion::with('translations')->find($this->questionId);

        if (! $question) {
            return; // Deleted before the job ran.
        }

        $source = (string) config('assessment.translation.source', 'en');
        $targets = array_diff($this->targetLocales(), [$source]);
        $hash = $question->sourceHash();

        // The English text to translate (question, option_a..d, explanation).
        $fields = [];
        foreach (AssessmentQuestion::TRANSLATABLE as $field) {
            $fields[$field] = $question->{$field};
        }

        $errors = [];

        foreach ($targets as $locale) {
            $existing = $question->translationFor($locale);

            // Never clobber a hand-corrected translation unless forced.
            if ($existing && $existing->edited_by_admin && ! $this->force) {
                continue;
            }

            // Already current — nothing changed since it was translated.
            if (! $this->force && $existing && $existing->status === 'done' && $existing->source_hash === $hash) {
                continue;
            }

            try {
                $translated = $translator->translate($fields, $source, $locale);

                $question->translations()->updateOrCreate(
                    ['locale' => $locale],
                    [
                        'question' => $translated['question'] ?? $fields['question'],
                        'option_a' => $translated['option_a'] ?? $fields['option_a'],
                        'option_b' => $translated['option_b'] ?? $fields['option_b'],
                        'option_c' => $translated['option_c'] ?? $fields['option_c'],
                        'option_d' => $translated['option_d'] ?? $fields['option_d'],
                        'explanation' => $translated['explanation'] ?? $fields['explanation'],
                        'source_hash' => $hash,
                        'edited_by_admin' => false, // machine output (a forced re-translate replaces any manual edit)
                        'status' => 'done',
                    ]
                );
            } catch (Throwable $e) {
                $errors[$locale] = $e->getMessage();
                Log::warning("Translation failed for question {$this->questionId} → {$locale}: {$e->getMessage()}");

                $question->translations()->updateOrCreate(
                    ['locale' => $locale],
                    ['status' => 'failed'] + $this->placeholderFor($existing, $fields)
                );
            }
        }

        // Surface the failure so the queue retries the still-broken locales (the
        // done ones are skipped on the retry, so this stays idempotent). Bubble
        // the actual provider error message (rate limit, auth, …) up so callers
        // can show *why* it failed rather than a generic notice.
        if ($errors) {
            throw new \RuntimeException(reset($errors));
        }
    }

    /**
     * Column defaults when we have to create a row just to record a failure and
     * no translation exists yet (the text columns are NOT NULL). Reuses whatever
     * a prior row already held so a transient failure doesn't wipe good text.
     *
     * @param  array<string, string|null>  $fields
     * @return array<string, string|null>
     */
    private function placeholderFor(?object $existing, array $fields): array
    {
        return [
            'question' => $existing?->question ?? $fields['question'],
            'option_a' => $existing?->option_a ?? $fields['option_a'],
            'option_b' => $existing?->option_b ?? $fields['option_b'],
            'option_c' => $existing?->option_c ?? $fields['option_c'],
            'option_d' => $existing?->option_d ?? $fields['option_d'],
            'explanation' => $existing?->explanation ?? $fields['explanation'],
            'source_hash' => $existing?->source_hash, // keep stale/null so a retry re-attempts
        ];
    }

    /** @return array<int, string> */
    private function targetLocales(): array
    {
        return $this->locales ?? (array) config('assessment.translation.locales', []);
    }
}
