<?php

namespace Modules\Assessment\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Student\Models\Student;

/**
 * Permission for one student to retake one Assessment Test. Granted by an admin
 * or trainer; consumed when the retake attempt starts.
 */
class AssessmentRetakeGrant extends Model
{
    protected $fillable = [
        'module_assessment_id', 'student_id', 'granted_by_type', 'granted_by_id',
        'granted_by_name', 'note', 'consumed_at', 'assessment_attempt_id',
    ];

    protected function casts(): array
    {
        return [
            'consumed_at' => 'datetime',
        ];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(ModuleAssessment::class, 'module_assessment_id');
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
