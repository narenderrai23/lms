<?php

namespace Modules\Course\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Trainer\Models\Trainer;

/**
 * A scheduled theory class for a batch. Trainers create these and mark
 * attendance against them.
 */
class ClassSession extends Model
{
    use SoftDeletes;

    // protected $table = 'class_sessions';

    protected $fillable = [
        'batch_id',
        'course_module_id',
        'trainer_id',
        'topic',
        'scheduled_at',
        'duration_min',
        'mode',
        'meeting_link',
        'room',
        'notes',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'duration_min' => 'integer',
            'status'       => 'integer',
            'deleted_at'   => 'datetime',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(CourseModule::class, 'course_module_id');
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(ClassAttendance::class);
    }

    /** End time derived from the start + duration. */
    public function endsAt(): \Illuminate\Support\Carbon
    {
        return $this->scheduled_at->copy()->addMinutes((int) $this->duration_min);
    }

    public function scopeUpcoming(Builder $q): Builder
    {
        return $q->where('status', 1)->where('scheduled_at', '>=', now()->startOfDay());
    }

    public static function statuses(): array
    {
        return [1 => 'Scheduled', 2 => 'Completed', 0 => 'Cancelled'];
    }

    public function getStatusLabelAttribute(): string
    {
        return match ((int) ($this->attributes['status'] ?? -1)) {
            1       => '<span class="badge bg-info">Scheduled</span>',
            2       => '<span class="badge bg-success">Completed</span>',
            0       => '<span class="badge bg-secondary">Cancelled</span>',
            default => '<span class="badge bg-secondary">Unknown</span>',
        };
    }
}
