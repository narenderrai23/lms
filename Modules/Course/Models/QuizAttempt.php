<?php

namespace Modules\Course\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Student\Models\Student;

class QuizAttempt extends Model
{
    protected $fillable = [
        'module_quiz_id', 'student_id', 'score', 'total_questions',
        'percentage', 'passed', 'started_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'score'           => 'integer',
            'total_questions' => 'integer',
            'percentage'      => 'decimal:2',
            'passed'          => 'boolean',
            'started_at'      => 'datetime',
            'completed_at'    => 'datetime',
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

    public function answers(): HasMany
    {
        return $this->hasMany(QuizAttemptAnswer::class);
    }
}
