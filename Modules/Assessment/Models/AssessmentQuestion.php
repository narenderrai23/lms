<?php

namespace Modules\Assessment\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentQuestion extends Model
{
    protected $fillable = [
        'module_assessment_id', 'external_id', 'module_no', 'topic', 'difficulty',
        'bloom', 'question', 'option_a', 'option_b', 'option_c', 'option_d',
        'correct_option', 'explanation', 'position',
    ];

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(ModuleAssessment::class, 'module_assessment_id');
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

    public function isCorrect(?string $letter): bool
    {
        return $letter !== null && strtoupper($letter) === strtoupper((string) $this->correct_option);
    }
}
