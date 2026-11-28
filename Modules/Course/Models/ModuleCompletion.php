<?php

namespace Modules\Course\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Modules\Trainer\Models\Trainer;

class ModuleCompletion extends Model
{
    // protected $table = 'module_completions';

    protected $fillable = [
        'course_enrollment_id', 'course_module_id', 'completed_at', 'trainer_approved',
        'manually_unlocked', 'unlocked_by', 'unlocked_at',
    ];

    /**
     * Bust the owning enrollment's cached progress summary when a module
     * completion / unlock changes, so module-based progress stays fresh.
     */
    protected static function booted(): void
    {
        $forget = fn (self $c) => Cache::forget("enrollment_progress:{$c->course_enrollment_id}");
        static::saved($forget);
        static::deleted($forget);
    }

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
            'trainer_approved' => 'boolean',
            'manually_unlocked' => 'boolean',
            'unlocked_at' => 'datetime',
        ];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(CourseEnrollment::class, 'course_enrollment_id');
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(CourseModule::class, 'course_module_id');
    }

    /**
     * Trainer who manually unlocked this module for the student (if any).
     */
    public function unlockedBy(): BelongsTo
    {
        return $this->belongsTo(Trainer::class, 'unlocked_by');
    }
}
