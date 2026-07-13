<?php

namespace Modules\Course\Services;

use Illuminate\Support\Facades\Cache;
use Modules\Course\Models\ContentView;
use Modules\Course\Models\ContentWatchSession;

/**
 * The MySQL half of the watch pipeline: convert between durable rows and the
 * in-memory "state" arrays, and bulk-UPSERT a batch of states into MySQL.
 *
 * Used by SyncWatchHistoryJob (drains Redis → persist) and, as a fallback, by
 * VideoProgressController when Redis is unavailable (persist a single state
 * inline so no heartbeat is lost). Bulk upserts bypass Eloquent model events, so
 * this also busts the per-enrollment progress cache the events would normally.
 */
class WatchSync
{
    /**
     * Read a durable content_views row into a state array (sessions excluded —
     * they are append-only by token and stay in MySQL). Returns a bare state
     * when no row exists yet.
     *
     * @return array<string, mixed>
     */
    public static function stateFromDb(int $enrollmentId, int $contentId): array
    {
        $v = ContentView::where('course_enrollment_id', $enrollmentId)
            ->where('course_content_id', $contentId)
            ->first();

        if (! $v) {
            return ['enrollment_id' => $enrollmentId, 'content_id' => $contentId, 'sessions' => []];
        }

        $ts = fn ($d) => $d ? $d->getTimestamp() : null;

        return [
            'enrollment_id'       => $enrollmentId,
            'content_id'          => $contentId,
            'duration_seconds'    => (int) $v->duration_seconds,
            'intervals'           => (array) ($v->intervals ?? []),
            'watched_seconds'     => (int) $v->watched_seconds,
            'total_watch_seconds' => (int) $v->total_watch_seconds,
            'position_seconds'    => (int) $v->position_seconds,
            'max_playback_rate'   => (float) $v->max_playback_rate,
            'watch_percent'       => (int) $v->watch_percent,
            'play_count'          => (int) $v->play_count,
            'first_viewed_at'     => $ts($v->first_viewed_at),
            'first_played_at'     => $ts($v->first_played_at),
            'last_viewed_at'      => $ts($v->last_viewed_at),
            'completed_at'        => $ts($v->completed_at),
            'sessions'            => [],
        ];
    }

    /**
     * Bulk-UPSERT a batch of watch states into content_views + their sessions,
     * then invalidate the affected enrollments' progress caches.
     *
     * @param  array<int, array<string, mixed>>  $states
     */
    public static function persist(array $states, int $now): void
    {
        $states = array_values(array_filter($states, fn ($s) => ! empty($s['enrollment_id']) && ! empty($s['content_id'])));
        if (empty($states)) {
            return;
        }

        // 1) content_views
        $viewRows = array_map(fn ($s) => WatchAggregator::buildViewRow($s, $now), $states);
        ContentView::upsert($viewRows, ['course_enrollment_id', 'course_content_id'], WatchAggregator::viewUpdateColumns());

        // 2) resolve the (now-existing) content_views ids for the session FK
        $enrollIds  = array_values(array_unique(array_map(fn ($s) => (int) $s['enrollment_id'], $states)));
        $contentIds = array_values(array_unique(array_map(fn ($s) => (int) $s['content_id'], $states)));

        $ids = ContentView::whereIn('course_enrollment_id', $enrollIds)
            ->whereIn('course_content_id', $contentIds)
            ->get(['id', 'course_enrollment_id', 'course_content_id'])
            ->keyBy(fn ($v) => $v->course_enrollment_id.':'.$v->course_content_id);

        // 3) content_watch_sessions
        $sessionRows = [];
        foreach ($states as $s) {
            if (empty($s['sessions'])) {
                continue;
            }
            $view = $ids->get($s['enrollment_id'].':'.$s['content_id']);
            if ($view) {
                $sessionRows = array_merge($sessionRows, WatchAggregator::buildSessionRows($view->id, $s['sessions'], $now));
            }
        }
        if ($sessionRows) {
            ContentWatchSession::upsert(
                $sessionRows,
                ['content_view_id', 'session_token'],
                ['end_seconds', 'end_percent', 'spent_seconds', 'updated_at']
            );
        }

        // 4) bulk upsert skips model events → bust progress caches ourselves
        foreach ($enrollIds as $id) {
            Cache::forget("enrollment_progress:{$id}");
        }
    }
}
