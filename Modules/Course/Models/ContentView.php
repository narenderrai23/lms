<?php

namespace Modules\Course\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class ContentView extends Model
{
    // protected $table = 'content_views';

    /**
     * Bust the owning enrollment's cached progress summary whenever a watch row
     * changes (every heartbeat), so the portal shows fresh progress on next load.
     */
    protected static function booted(): void
    {
        $forget = fn (self $view) => Cache::forget("enrollment_progress:{$view->course_enrollment_id}");
        static::saved($forget);
        static::deleted($forget);
    }

    protected $fillable = [
        'course_enrollment_id', 'course_content_id',
        'watch_percent', 'duration_seconds', 'watched_seconds',
        'total_watch_seconds', 'max_playback_rate', 'position_seconds', 'intervals',
        'play_count', 'first_viewed_at', 'first_played_at', 'last_viewed_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'first_viewed_at' => 'datetime',
            'first_played_at' => 'datetime',
            'last_viewed_at' => 'datetime',
            'completed_at' => 'datetime',
            'play_count' => 'integer',
            'watch_percent' => 'integer',
            'duration_seconds' => 'integer',
            'watched_seconds' => 'integer',
            'total_watch_seconds' => 'integer',
            'max_playback_rate' => 'float',
            'position_seconds' => 'integer',
            'intervals' => 'array',
        ];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(CourseEnrollment::class, 'course_enrollment_id');
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(CourseContent::class, 'course_content_id');
    }

    /** The individual viewing sessions (each play→pause span) behind this row. */
    public function sessions(): HasMany
    {
        return $this->hasMany(ContentWatchSession::class, 'content_view_id');
    }

    /** A video lesson counts as complete once its unique-watch % crosses the gate. */
    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    /** Total watch time as a compact "1h 04m" / "6m 12s" label. */
    public function watchTimeForHumans(): string
    {
        return self::secondsForHumans((int) $this->total_watch_seconds);
    }

    /**
     * Format a second count as a compact human label. Static so reports can reuse
     * it for aggregated totals without an instance.
     */
    public static function secondsForHumans(int $seconds): string
    {
        if ($seconds <= 0) {
            return '0s';
        }

        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);
        $s = $seconds % 60;

        if ($h > 0) {
            return sprintf('%dh %02dm', $h, $m);
        }
        if ($m > 0) {
            return sprintf('%dm %02ds', $m, $s);
        }

        return $s.'s';
    }
}
