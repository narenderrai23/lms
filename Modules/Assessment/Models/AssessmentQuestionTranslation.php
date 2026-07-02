<?php

namespace Modules\Assessment\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A single question rendered in one target language. English lives on
 * {@see AssessmentQuestion}; there is at most one row here per (question, locale).
 */
class AssessmentQuestionTranslation extends Model
{
    protected $fillable = [
        'assessment_question_id', 'locale', 'question',
        'option_a', 'option_b', 'option_c', 'option_d',
        'explanation', 'source_hash', 'edited_by_admin', 'status',
    ];

    protected $casts = [
        'edited_by_admin' => 'boolean',
    ];

    public function question(): BelongsTo
    {
        return $this->belongsTo(AssessmentQuestion::class, 'assessment_question_id');
    }
}
