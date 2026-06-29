<?php

namespace Modules\Assessment\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Assessment\Support\ResultGrade;
use Modules\Student\Models\Student;

class AssessmentAttempt extends Model
{
    protected $fillable = [
        'module_assessment_id', 'student_id', 'score', 'total_questions',
        'presented_question_ids', 'percentage', 'passed', 'started_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'score'                  => 'integer',
            'total_questions'        => 'integer',
            'presented_question_ids' => 'array',
            'percentage'             => 'decimal:2',
            'passed'                 => 'boolean',
            'started_at'             => 'datetime',
            'completed_at'           => 'datetime',
        ];
    }

    /**
     * The grade band (label, stars, colour, message) for this attempt's score.
     */
    public function grade(): ResultGrade
    {
        return ResultGrade::fromPercentage($this->percentage === null ? null : (float) $this->percentage);
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(ModuleAssessment::class, 'module_assessment_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(AssessmentAnswer::class);
    }
}
