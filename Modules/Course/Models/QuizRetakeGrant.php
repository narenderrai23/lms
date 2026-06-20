<?php

namespace Modules\Course\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Student\Models\Student;

/**
 * Permission for one student to retake one Assessment Test. Granted by an admin
 * or trainer; consumed when the retake attempt starts.
 */
class QuizRetakeGrant extends Model
{
    protected $fillable = [
        'module_quiz_id', 'student_id', 'granted_by_type', 'granted_by_id',
        'granted_by_name', 'note', 'consumed_at', 'quiz_attempt_id',
    ];

    protected function casts(): array
    {
        return [
            'consumed_at' => 'datetime',
        ];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(ModuleQuiz::class, 'module_quiz_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function scopeUnconsumed(Builder $q): Builder
    {
        return $q->whereNull('consumed_at');
    }

    public function isConsumed(): bool
    {
        return $this->consumed_at !== null;
    }
}
