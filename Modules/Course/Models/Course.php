<?php

namespace Modules\Course\Models;

use App\Models\Traits\HasHashedMediaTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Course\database\factories\CourseFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Assessment\Models\ModuleAssessment;
use Modules\Student\Models\Student;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Course extends Model implements HasMedia
{
    use HasFactory, HasHashedMediaTrait, SoftDeletes;

    // protected $table = 'courses';

    protected $fillable = [
        'title',
        'code',
        'slug',
        'summary',
        'description', 
        'cover_image',
        'duration_weeks', 
        'fee_min', 
        'fee_max',
        'language_default', 
        'languages_supported', 
        'status',
    ];

    protected function casts(): array
    {
        return [
            'languages_supported' => 'array',
            'fee_min' => 'decimal:2',
            'fee_max' => 'decimal:2',
            'status' => 'integer',
        ];
    }

    /**
     * The cover image lives in the "courses" media collection. Marked single-file
     * so uploading a new cover automatically replaces (and cleans up) the old one
     * — a course only ever has one cover image.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('courses')->singleFile();
    }

    /**
     * Create resized copies of the uploaded cover image so the catalogue
     * and admin previews can render a small thumbnail instead of the original.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(250)
            ->height(250)
            ->quality(70);

        $this->addMediaConversion('thumb300')
            ->width(600)
            ->height(600)
            ->quality(100);
    }

    /**
     * Reliable cover image URL for catalogue and portal cards.
     *
     * The `cover_image` column can be null or stale — e.g. legacy courses
     * created before the column existed, or an upload where the media file
     * was stored but the follow-up column write failed. In those cases the
     * media file still exists, which is why the admin view (which reads the
     * media library directly) shows the image while the student portal —
     * which trusted the column — fell back to the placeholder icon.
     *
     * Resolve from the media library first (preferring the generated
     * thumb300 conversion), then fall back to the raw column, then null.
     */
    protected function thumbnailUrl(): Attribute
    {
        return Attribute::get(function () {
            $media = $this->getFirstMedia('courses');

            if ($media) {
                return $media->hasGeneratedConversion('thumb300')
                    ? $media->getUrl('thumb300')
                    : $media->getUrl();
            }

            return $this->cover_image ?: null;
        });
    }

    /**
     * Small cover thumbnail for compact UI (dashboard list rows, avatars).
     *
     * Prefers the 250×250 `thumb` conversion so we ship a lightweight image
     * instead of the larger `thumb300`. Falls back to the same resolution
     * chain as {@see thumbnailUrl()} when the conversion isn't available.
     */
    protected function thumbnailSmallUrl(): Attribute
    {
        return Attribute::get(function () {
            $media = $this->getFirstMedia('courses');

            if ($media) {
                return $media->hasGeneratedConversion('thumb')
                    ? $media->getUrl('thumb')
                    : $media->getUrl();
            }

            return $this->cover_image ?: null;
        });
    }

    /**
     * Resolve the module's factory, which lives outside Laravel's default
     * Database\Factories namespace.
     */
    protected static function newFactory(): Factory
    {
        return CourseFactory::new();
    }

    public function modules(): HasMany
    {
        return $this->hasMany(CourseModule::class)->orderBy('position');
    }

    /**
     * All Assessment Tests for this course (per-module quizzes + any
     * course-level quizzes such as the Final Exam).
     */
    public function quizzes(): HasMany
    {
        return $this->hasMany(ModuleAssessment::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class);
    }

    /**
     * Batches (cohorts) running this course across centers.
     */
    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    /**
     * Students enrolled in this course (many-to-many through course_enrollments).
     */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'course_enrollments')
            ->withPivot(['status', 'started_at', 'expires_at'])
            ->withTimestamps();
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('status', 1);
    }
}
