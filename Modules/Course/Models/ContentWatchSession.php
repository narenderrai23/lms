<?php

namespace Modules\Course\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One viewing session of a video lesson (a single play→pause span). See the
 * content_watch_sessions migration. Belongs to a ContentView (the per-student,
 * per-content watch row).
 */
class ContentWatchSession extends Model
{
    // protected $table = 'content_watch_sessions';

    protected $fillable = [
        'content_view_id', 'session_token', 'started_at',
        'start_seconds', 'end_seconds', 'start_percent', 'end_percent',
        'spent_seconds',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'start_seconds' => 'integer',
            'end_seconds' => 'integer',
            'start_percent' => 'integer',
            'end_percent' => 'integer',
            'spent_seconds' => 'integer',
        ];
    }

    public function view(): BelongsTo
    {
        return $this->belongsTo(ContentView::class, 'content_view_id');
    }

    /** Time spent in this session as a compact "6m 12s" label. */
    public function spentForHumans(): string
    {
        return ContentView::secondsForHumans((int) $this->spent_seconds);
    }
}
