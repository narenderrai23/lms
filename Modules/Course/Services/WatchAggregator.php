<?php

namespace Modules\Course\Services;

use Illuminate\Support\Carbon;
use Modules\Course\Services\WatchIntervals;

/**
 * Pure watch-state maths, shared by the hot path (WatchRedisStore) and the
 * durable path (SyncWatchHistoryJob) so both fold a heartbeat identically.
 *
 * A "state" is a plain array mirroring the content_views columns plus a
 * token-keyed `sessions` map. Timestamps are unix seconds (int) or null.
 * apply() takes the current state + one heartbeat and returns the next state;
 * buildViewRow()/buildSessionRows() turn a state into MySQL upsert rows.
 *
 * Nothing here touches Redis, the DB, the request or the clock — callers pass
 * `now` in — which keeps it trivially testable and safe to run inside a job.
 */
class WatchAggregator
{
    /** Unique-coverage percentage at which a video lesson is complete. */
    public const COMPLETE_PERCENT = 90;

    /** Upper bound on any single spent/session value accepted (anti-abuse). */
    private const MAX_SECONDS = 86400;

    /**
     * Fold one heartbeat into the running state.
     *
     * @param  array<string, mixed>  $state  current state (empty for a new video)
     * @param  array<string, mixed>  $in     validated heartbeat payload
     * @return array<string, mixed>  next state
     */
    public static function apply(array $state, array $in, int $now): array
    {
        $duration = max((int) round((float) ($in['duration'] ?? 0)), (int) ($state['duration_seconds'] ?? 0));

        // Unique-coverage merge (anti-cheat): union of actually-played ranges.
        $merge = WatchIntervals::merge(
            (array) ($state['intervals'] ?? []),
            self::normalizeSegments($in['segments'] ?? []),
            $duration
        );

        $total = (int) ($state['total_watch_seconds'] ?? 0)
            + min(self::MAX_SECONDS, max(0, (int) round((float) ($in['spent'] ?? 0))));

        $rate = max((float) ($in['rate'] ?? 0), (float) ($state['max_playback_rate'] ?? 0));

        $position = (int) round((float) ($in['position'] ?? 0));
        if ($duration > 0) {
            $position = min($position, $duration);
        }

        $percent = $duration > 0
            ? min(100, (int) round($merge['seconds'] / $duration * 100))
            : (int) ($state['watch_percent'] ?? 0);

        $firstViewed = $state['first_viewed_at'] ?? $now;
        $completed   = $state['completed_at'] ?? null;
        if ($completed === null && $percent >= self::COMPLETE_PERCENT) {
            $completed = $now;
        }

        // ── Per-view session (play→pause span), keyed by client token ──
        $sessions   = (array) ($state['sessions'] ?? []);
        $playCount  = (int) ($state['play_count'] ?? 0);
        $firstPlay  = $state['first_played_at'] ?? null;

        if (! empty($in['session']['token'])) {
            $tok   = (string) $in['session']['token'];
            $start = (int) round((float) ($in['session']['start'] ?? 0));
            $end   = (int) round((float) ($in['session']['end'] ?? 0));
            $spent = min(self::MAX_SECONDS, max(0, (int) round((float) ($in['session']['spent'] ?? 0))));

            if (! isset($sessions[$tok])) {
                $playCount++;                       // a new play of this video
                $firstPlay ??= $now;
                $sessions[$tok] = ['started_at' => $now, 'start_seconds' => $start];
                // Bound the map so a pathological client can't grow it forever.
                if (count($sessions) > 500) {
                    $sessions = array_slice($sessions, -500, null, true);
                }
            }
            $sessions[$tok]['end_seconds']   = $end;
            $sessions[$tok]['spent_seconds'] = $spent;
            $sessions[$tok]['start_percent'] = self::pct((int) $sessions[$tok]['start_seconds'], $duration);
            $sessions[$tok]['end_percent']   = self::pct($end, $duration);
        }

        return [
            'enrollment_id'       => (int) ($state['enrollment_id'] ?? 0),
            'content_id'          => (int) ($state['content_id'] ?? 0),
            'duration_seconds'    => $duration,
            'intervals'           => $merge['intervals'],
            'watched_seconds'     => $merge['seconds'],
            'total_watch_seconds' => $total,
            'position_seconds'    => $position,
            'max_playback_rate'   => $rate,
            'watch_percent'       => $percent,
            'play_count'          => $playCount,
            'first_viewed_at'     => $firstViewed,
            'first_played_at'     => $firstPlay,
            'last_viewed_at'      => $now,
            'completed_at'        => $completed,
            'sessions'            => $sessions,
        ];
    }

    /**
     * A content_views upsert row from a state. Timestamps are rendered to
     * datetime strings; intervals is JSON-encoded (upsert bypasses casts).
     *
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    public static function buildViewRow(array $state, int $now): array
    {
        // Render unix timestamps in the app timezone (Carbon 3's createFromTimestamp
        // defaults to UTC, which would shift every stored datetime by the offset).
        $tz = config('app.timezone');
        $ts = fn ($v) => $v ? Carbon::createFromTimestamp((int) $v, $tz)->toDateTimeString() : null;
        $nowStr = Carbon::createFromTimestamp($now, $tz)->toDateTimeString();

        return [
            'course_enrollment_id' => (int) ($state['enrollment_id'] ?? 0),
            'course_content_id'    => (int) ($state['content_id'] ?? 0),
            'duration_seconds'     => (int) ($state['duration_seconds'] ?? 0) ?: null,
            'intervals'            => json_encode(array_values((array) ($state['intervals'] ?? []))),
            'watched_seconds'      => (int) ($state['watched_seconds'] ?? 0),
            'total_watch_seconds'  => (int) ($state['total_watch_seconds'] ?? 0),
            'position_seconds'     => (int) ($state['position_seconds'] ?? 0),
            'max_playback_rate'    => (float) ($state['max_playback_rate'] ?? 0) ?: null,
            'watch_percent'        => (int) ($state['watch_percent'] ?? 0),
            'play_count'           => (int) ($state['play_count'] ?? 0),
            'first_viewed_at'      => $ts($state['first_viewed_at'] ?? null),
            'first_played_at'      => $ts($state['first_played_at'] ?? null),
            'last_viewed_at'       => $ts($state['last_viewed_at'] ?? null),
            'completed_at'         => $ts($state['completed_at'] ?? null),
            'created_at'           => $nowStr,
            'updated_at'           => $nowStr,
        ];
    }

    /**
     * content_watch_sessions upsert rows for a state's sessions map.
     *
     * @param  array<string, array<string, mixed>>  $sessions
     * @return array<int, array<string, mixed>>
     */
    public static function buildSessionRows(int $viewId, array $sessions, int $now): array
    {
        $tz = config('app.timezone');
        $ts = fn ($v) => $v ? Carbon::createFromTimestamp((int) $v, $tz)->toDateTimeString() : null;
        $nowStr = Carbon::createFromTimestamp($now, $tz)->toDateTimeString();
        $rows = [];

        foreach ($sessions as $token => $s) {
            $rows[] = [
                'content_view_id' => $viewId,
                'session_token'   => (string) $token,
                'started_at'      => $ts($s['started_at'] ?? null),
                'start_seconds'   => (int) ($s['start_seconds'] ?? 0),
                'end_seconds'     => (int) ($s['end_seconds'] ?? 0),
                'start_percent'   => (int) ($s['start_percent'] ?? 0),
                'end_percent'     => (int) ($s['end_percent'] ?? 0),
                'spent_seconds'   => (int) ($s['spent_seconds'] ?? 0),
                'created_at'      => $nowStr,
                'updated_at'      => $nowStr,
            ];
        }

        return $rows;
    }

    /**
     * Columns updated on a content_views upsert conflict (everything but the
     * unique key + created_at).
     *
     * @return array<int, string>
     */
    public static function viewUpdateColumns(): array
    {
        return [
            'duration_seconds', 'intervals', 'watched_seconds', 'total_watch_seconds',
            'position_seconds', 'max_playback_rate', 'watch_percent', 'play_count',
            'first_viewed_at', 'first_played_at', 'last_viewed_at', 'completed_at', 'updated_at',
        ];
    }

    private static function pct(int $seconds, int $duration): int
    {
        return $duration > 0 ? min(100, (int) round($seconds / $duration * 100)) : 0;
    }

    /**
     * Coerce an incoming segment list into numeric [start,end] pairs.
     *
     * @param  array<int, mixed>  $segments
     * @return array<int, array{0: float, 1: float}>
     */
    private static function normalizeSegments(array $segments): array
    {
        $out = [];
        foreach ($segments as $seg) {
            if (is_array($seg) && isset($seg[0], $seg[1]) && is_numeric($seg[0]) && is_numeric($seg[1])) {
                $out[] = [(float) $seg[0], (float) $seg[1]];
            }
        }

        return $out;
    }
}
