<?php

namespace Modules\Course\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * An Assessment Test attached to a course module (or the course itself, for the
 * Final Exam).
 */
class ModuleQuiz extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'course_id', 'course_module_id', 'title', 'instructions',
        'pass_percentage', 'time_limit_minutes', 'question_count',
        'shuffle_questions', 'shuffle_options', 'is_published',
    ];

    protected function casts(): array
    {
        return [
            'pass_percentage'    => 'integer',
            'time_limit_minutes' => 'integer',
            'question_count'     => 'integer',
            'shuffle_questions'  => 'boolean',
            'shuffle_options'    => 'boolean',
            'is_published'       => 'boolean',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(CourseModule::class, 'course_module_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(QuizQuestion::class)->orderBy('position');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function retakeGrants(): HasMany
    {
        return $this->hasMany(QuizRetakeGrant::class);
    }

    /**
     * A course-level quiz (e.g. Final Exam) isn't tied to a single module.
     */
    public function isCourseLevel(): bool
    {
        return $this->course_module_id === null;
    }
}
