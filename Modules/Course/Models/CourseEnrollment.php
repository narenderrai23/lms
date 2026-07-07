<?php

namespace Modules\Course\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Student\Models\Student;

class CourseEnrollment extends Model
{
    use HasFactory;

    // protected $table = 'course_enrollments';

    protected $fillable = [
        'student_id', 'course_id', 'batch_id', 'started_at', 'expires_at', 'status',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
            'status' => 'integer',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * The batch (cohort) this enrollment belongs to, if any. Through the batch
     * the enrollment resolves its center and trainer.
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function moduleCompletions(): HasMany
    {
        return $this->hasMany(ModuleCompletion::class);
    }

    public function contentViews(): HasMany
    {
        return $this->hasMany(ContentView::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('status', 1)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }

    /**
     * Map the enrollment status code to a human label.
     */
    public static function statuses(): array
    {
        return [
            1 => 'Active',
            0 => 'Inactive',
            2 => 'Pending',
            3 => 'Completed',
        ];
    }

    /**
     * Status as an HTML badge (for datatables / show pages).
     */
    public function getStatusLabelAttribute(): string
    {
        return match ((int) ($this->attributes['status'] ?? -1)) {
            1       => '<span class="badge bg-success">Active</span>',
            0       => '<span class="badge bg-secondary">Inactive</span>',
            2       => '<span class="badge bg-warning text-dark">Pending</span>',
            3       => '<span class="badge bg-info">Completed</span>',
            default => '<span class="badge bg-secondary">Unknown</span>',
        };
    }

    /**
     * True when the enrollment has an expiry in the past.
     */
    public function getIsExpiredAttribute(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * Percentage of the course's modules this enrollment has completed.
     *
     * A module counts as complete when it has a module_completions row with a
     * completed_at timestamp (and, for trainer-gated modules, trainer_approved).
     * Returns 0 when the course has no modules.
     *
     * Uses the already-loaded `moduleCompletions` relation when available to
     * avoid an extra query per enrollment.
     */
    public function progressPercent(): int
    {
        $modules = $this->course?->modules ?? collect();
        $total = $modules->count();

        if ($total === 0) {
            return 0;
        }

        $completions = $this->relationLoaded('moduleCompletions')
            ? $this->moduleCompletions->keyBy('course_module_id')
            : $this->moduleCompletions()->get()->keyBy('course_module_id');

        $done = $modules->filter(function (CourseModule $module) use ($completions) {
            $completion = $completions->get($module->id);

            if (! $completion || ! $completion->completed_at) {
                return false;
            }

            return $module->requires_trainer_approval
                ? (bool) $completion->trainer_approved
                : true;
        })->count();

        return (int) round(($done / $total) * 100);
    }

    /**
     * Progress percentage based on lessons (contents) viewed, not module
     * completions. A content counts as "viewed" when a content_views row exists
     * for it (any watch_percent > 0, or first_viewed_at is set).
     *
     * This gives meaningful progress for students actively consuming content
     * even if they have not yet completed a full module.
     *
     * Reels and FAQs are excluded (they are not tracked as sequential lessons).
     *
     * Falls back to progressPercent() (module-based) when no content rows
     * exist on the course (e.g. empty/new courses).
     *
     * Uses already-loaded relations when available to avoid N+1 queries.
     */
    public function contentProgressPercent(): int
    {
        $modules = $this->course?->modules ?? collect();

        // Collect all non-reel, non-faq content IDs across all modules.
        $allContentIds = $modules->flatMap(function ($module) {
            $contents = $module->relationLoaded('contents')
                ? $module->contents
                : $module->contents()->get();

            return $contents
                ->filter(fn ($c) => ! in_array($c->type, ['reel', 'faq'], true))
                ->pluck('id');
        });

        $total = $allContentIds->count();

        if ($total === 0) {
            // No trackable content — fall back to module-completion progress.
            return $this->progressPercent();
        }

        $viewedIds = $this->relationLoaded('contentViews')
            ? $this->contentViews
                ->whereNotNull('first_viewed_at')
                ->pluck('course_content_id')
            : $this->contentViews()
                ->whereNotNull('first_viewed_at')
                ->pluck('course_content_id');

        $viewed = $allContentIds->intersect($viewedIds)->count();

        return (int) round(($viewed / $total) * 100);
    }

    public function isModuleUnlocked(CourseModule $module): bool
    {
        // Trainer manual override: a module unlocked for this specific student
        // is accessible directly, regardless of the sequential chain.
        $own = $this->moduleCompletions()
            ->where('course_module_id', $module->id)
            ->first();

        if ($own && $own->manually_unlocked) {
            return true;
        }

        $previous = CourseModule::where('course_id', $this->course_id)
            ->where('position', '<', $module->position)
            ->orderByDesc('position')
            ->first();

        if (! $previous) {
            return true;
        }

        $completion = $this->moduleCompletions()
            ->where('course_module_id', $previous->id)
            ->first();

        if (! $completion) {
            return false;
        }

        if ($previous->requires_trainer_approval) {
            return (bool) $completion->trainer_approved;
        }

        return (bool) $completion->completed_at;
    }
}
