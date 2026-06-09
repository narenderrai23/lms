<?php

namespace Modules\Course\Models;

use App\Models\Traits\HasHashedMediaTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Course\database\factories\CourseFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Student\Models\Student;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Course extends Model implements HasMedia
{
    use HasFactory, HasHashedMediaTrait, SoftDeletes;

    // protected $table = 'courses';

    protected $fillable = [
        'title', 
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
            ->width(300)
            ->height(300)
            ->quality(70);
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

    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class);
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
