<?php

namespace Modules\Assessment\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Assessment\Support\AssessmentSettings;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseModule;

/**
 * An Assessment Test attached to a course module (or the course itself, for the
 * Final Exam).
 */
class ModuleAssessment extends Model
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
        return $this->hasMany(AssessmentQuestion::class)->orderBy('position');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(AssessmentAttempt::class);
    }

    public function retakeGrants(): HasMany
    {
        return $this->hasMany(AssessmentRetakeGrant::class);
    }

    /**
     * The course-wise Final Assessment (published, no module) for a course, if any.
     */
    public static function finalFor(int $courseId): ?self
    {
        return static::where('course_id', $courseId)
            ->whereNull('course_module_id')
            ->where('is_published', true)
            ->orderBy('id')
            ->first();
    }

    /**
     * A course-level quiz (e.g. Final Exam) isn't tied to a single module.
     */
    public function isCourseLevel(): bool
    {
        return $this->course_module_id === null;
    }

    /**
     * Effective time limit (minutes) for taking this quiz: the quiz's own
     * time_limit_minutes when set, otherwise the global default from
     * AssessmentSettings (the configurable quiz_duration_minutes).
     */
    public function effectiveTimeLimitMinutes(): int
    {
        return (int) ($this->time_limit_minutes ?: AssessmentSettings::durationMinutes());
    }
}
