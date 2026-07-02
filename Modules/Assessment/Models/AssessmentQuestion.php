<?php

namespace Modules\Assessment\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentQuestion extends Model
{
    /** English fields that make up a question's translatable content. */
    public const TRANSLATABLE = ['question', 'option_a', 'option_b', 'option_c', 'option_d', 'explanation'];

    protected $fillable = [
        'module_assessment_id', 'external_id', 'module_no', 'topic', 'difficulty',
        'bloom', 'question', 'option_a', 'option_b', 'option_c', 'option_d',
        'correct_option', 'explanation', 'position',
    ];

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(ModuleAssessment::class, 'module_assessment_id');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(AssessmentQuestionTranslation::class);
    }

    /**
     * Options as a letter => text map (A..D), for rendering.
     *
     * @return array<string, string>
     */
    public function options(): array
    {
        return [
            'A' => $this->option_a,
            'B' => $this->option_b,
            'C' => $this->option_c,
            'D' => $this->option_d,
        ];
    }

    /**
     * The translation row for a locale, taken from the already-loaded relation
     * (no extra query when `translations` is eager-loaded).
     */
    public function translationFor(?string $locale): ?AssessmentQuestionTranslation
    {
        if (! $locale) {
            return null;
        }

        return $this->translations->firstWhere('locale', $locale);
    }

    /**
     * The English content this question would be translated from, hashed. Used to
     * detect when a translation is stale after the English is edited.
     */
    public function sourceHash(): string
    {
        $parts = array_map(fn ($field) => (string) $this->{$field}, self::TRANSLATABLE);

        return sha1(implode("\x1f", $parts));
    }

    /**
     * The question rendered in $locale, falling back to English field-by-field
     * when a translation is missing. `correct_option` is the untranslated A..D
     * letter, so grading is identical in every language.
     *
     * @return object{question:string, options:array<string,string>, explanation:?string, correct_option:string}
     */
    public function localized(?string $locale = null): object
    {
        $source = (string) config('assessment.translation.source', 'en');
        $t = ($locale && $locale !== $source) ? $this->translationFor($locale) : null;

        return (object) [
            'question' => $t->question ?? $this->question,
            'options' => [
                'A' => $t->option_a ?? $this->option_a,
                'B' => $t->option_b ?? $this->option_b,
                'C' => $t->option_c ?? $this->option_c,
                'D' => $t->option_d ?? $this->option_d,
            ],
            'explanation' => ($t && $t->explanation !== null) ? $t->explanation : $this->explanation,
            'correct_option' => (string) $this->correct_option,
        ];
    }

    public function isCorrect(?string $letter): bool
    {
        return $letter !== null && strtoupper($letter) === strtoupper((string) $this->correct_option);
    }
}
