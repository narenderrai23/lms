<?php

namespace Modules\Course\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Center\Models\Center;
use Modules\Student\Models\Student;
use Modules\Trainer\Models\Trainer;

/**
 * A batch (cohort) is the join entity that connects a Center, a Course and a
 * Trainer. Students belong to a batch through their course_enrollments.batch_id.
 */
class Batch extends Model
{
    use HasFactory, SoftDeletes;

    // protected $table = 'batches';

    protected $fillable = [
        'code',
        'name',
        'center_id',
        'course_id',
        'trainer_id',
        'start_date',
        'end_date',
        'capacity',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date'   => 'date',
            'capacity'   => 'integer',
            'status'     => 'integer',
            'deleted_at' => 'datetime',
        ];
    }

    public function center(): BelongsTo
    {
        return $this->belongsTo(Center::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class);
    }

    /**
     * Enrollments placed into this batch (source of truth for its students).
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class);
    }

    /** Theory class sessions scheduled for this batch. */
    public function classSessions(): HasMany
    {
        return $this->hasMany(ClassSession::class);
    }

    /** Certificates issued to this batch's students. */
    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    /**
     * Students in this batch, resolved through their enrollments.
     */
    public function students(): HasManyThrough
    {
        return $this->hasManyThrough(
            Student::class,
            CourseEnrollment::class,
            'batch_id',    // FK on course_enrollments -> batches
            'id',          // local key on students
            'id',          // local key on batches
            'student_id'   // FK on course_enrollments -> students
        );
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('status', 1);
    }

    /**
     * Status as an HTML badge (for datatables / show pages).
     */
    public function getStatusLabelAttribute(): string
    {
        return match ((int) ($this->attributes['status'] ?? -1)) {
            1       => '<span class="badge bg-success">Active</span>',
            0       => '<span class="badge bg-secondary">Inactive</span>',
            2       => '<span class="badge bg-info">Upcoming</span>',
            3       => '<span class="badge bg-primary">Completed</span>',
            default => '<span class="badge bg-secondary">Unknown</span>',
        };
    }

    protected static function newFactory()
    {
        return \Modules\Course\database\factories\BatchFactory::new();
    }
}
