<?php

namespace Modules\Course\Services;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;

/**
 * Hot storage for live video-watch state — the Redis half of the pipeline:
 *
 *     player heartbeat → API → Redis Hash  watch:{student}:{video}
 *                            → Redis Set   dirty_watch_keys
 *                            → (later) SyncWatchHistoryJob → MySQL
 *
 * Every heartbeat folds into an in-memory hash instead of writing MySQL, and the
 * key is flagged in a dirty set. A queued job (SyncWatchHistoryJob) periodically
 * drains the dirty set and bulk-UPSERTs into MySQL — so thousands of concurrent
 * 3-second heartbeats cost O(1) Redis ops each, not a DB write apiece.
 *
 * The hash is seeded from the existing content_views row the first time it is
 * touched (so running totals / first_* timestamps continue, never reset), then
 * lives entirely in Redis until it expires from inactivity.
 */
class WatchRedisStore
{
    /** Redis Set of dirty "{student}:{content}" members awaiting a MySQL sync. */
    public const DIRTY_SET = 'dirty_watch_keys';

    /**
     * Hash TTL. Long enough that if the sync worker is down, buffered state
     * survives a full day before expiring — bounding the worst-case loss window.
     * Refreshed on every heartbeat, so an active viewing never expires.
     */
    private const TTL = 86400;

    public static function key(int $studentId, int $contentId): string
    {
        return "watch:{$studentId}:{$contentId}";
    }

    /**
     * Fold one heartbeat into the hash and flag it dirty. Returns the new state
     * so the controller can answer the client (percent / completed / plays).
     *
     * @param  array<string, mixed>  $in  validated heartbeat payload
     * @return array<string, mixed>       next state
     */
    public static function record(int $studentId, int $enrollmentId, int $contentId, array $in, int $now): array
    {
        $member = "{$studentId}:{$contentId}";
        $key    = "watch:{$member}";

        $mutate = function () use ($key, $member, $enrollmentId, $contentId, $in, $now) {
            $raw   = Redis::hgetall($key);
            $state = $raw ? self::decode($raw) : self::seedFromDb($enrollmentId, $contentId);

            $state['enrollment_id'] = $enrollmentId;
            $state['content_id']    = $contentId;

            $next = WatchAggregator::apply($state, $in, $now);

            Redis::hmset($key, self::encode($next));
            Redis::expire($key, self::TTL);
            Redis::sadd(self::DIRTY_SET, $member);

            return $next;
        };

        // Serialize concurrent beats for the SAME key — e.g. a pagehide beacon
        // racing an in-flight fetch — so one read-modify-write can't clobber the
        // other. Contention is rare (per-viewer beats are ~3s apart), so on the
        // off chance the lock can't be acquired we still record best-effort.
        $lock = Cache::lock("watch:lock:{$member}", 5);

        try {
            return $lock->block(3, $mutate);
        } catch (LockTimeoutException $e) {
            return $mutate();
        }
    }

    /**
     * Read the live hot state for a (student, content), or null if none is
     * buffered. Used to overlay the freshest position/percent onto the viewer
     * payload so the current lesson isn't shown up to a sync-interval stale.
     *
     * @return array<string, mixed>|null
     */
    public static function peek(int $studentId, int $contentId): ?array
    {
        $raw = Redis::hgetall(self::key($studentId, $contentId));

        return $raw ? self::decode($raw) : null;
    }

    /** All dirty members ("{student}:{content}") currently awaiting a sync. */
    public static function dirtyMembers(): array
    {
        return array_values((array) Redis::smembers(self::DIRTY_SET));
    }

    /**
     * Read + decode the hash for a dirty member, or null if it has expired.
     *
     * @return array<string, mixed>|null
     */
    public static function readState(string $member): ?array
    {
        $raw = Redis::hgetall("watch:{$member}");

        return $raw ? self::decode($raw) : null;
    }

    /** Drop members from the dirty set after they've been synced to MySQL. */
    public static function clearDirty(array $members): void
    {
        if ($members) {
            Redis::srem(self::DIRTY_SET, ...$members);
        }
    }

    /**
     * Seed a fresh hash from the durable content_views row (via WatchSync) so
     * running totals and first_* timestamps continue rather than resetting.
     *
     * @return array<string, mixed>
     */
    private static function seedFromDb(int $enrollmentId, int $contentId): array
    {
        return WatchSync::stateFromDb($enrollmentId, $contentId);
    }

    /**
     * Flatten a state to string hash fields (Redis stores strings). Complex
     * fields are JSON; null timestamps become ''.
     *
     * @param  array<string, mixed>  $s
     * @return array<string, string>
     */
    private static function encode(array $s): array
    {
        return [
            'enrollment_id'       => (string) ($s['enrollment_id'] ?? 0),
            'content_id'          => (string) ($s['content_id'] ?? 0),
            'duration_seconds'    => (string) ($s['duration_seconds'] ?? 0),
            'watched_seconds'     => (string) ($s['watched_seconds'] ?? 0),
            'total_watch_seconds' => (string) ($s['total_watch_seconds'] ?? 0),
            'position_seconds'    => (string) ($s['position_seconds'] ?? 0),
            'max_playback_rate'   => (string) ($s['max_playback_rate'] ?? 0),
            'watch_percent'       => (string) ($s['watch_percent'] ?? 0),
            'play_count'          => (string) ($s['play_count'] ?? 0),
            'first_viewed_at'     => (string) ($s['first_viewed_at'] ?? ''),
            'first_played_at'     => (string) ($s['first_played_at'] ?? ''),
            'last_viewed_at'      => (string) ($s['last_viewed_at'] ?? ''),
            'completed_at'        => (string) ($s['completed_at'] ?? ''),
            'intervals'           => json_encode(array_values((array) ($s['intervals'] ?? []))),
            'sessions'            => json_encode((object) ($s['sessions'] ?? [])),
        ];
    }

    /**
     * Inverse of encode().
     *
     * @param  array<string, string>  $r
     * @return array<string, mixed>
     */
    private static function decode(array $r): array
    {
        $int   = fn ($k) => (int) ($r[$k] ?? 0);
        $stamp = fn ($k) => isset($r[$k]) && $r[$k] !== '' ? (int) $r[$k] : null;

        return [
            'enrollment_id'       => $int('enrollment_id'),
            'content_id'          => $int('content_id'),
            'duration_seconds'    => $int('duration_seconds'),
            'watched_seconds'     => $int('watched_seconds'),
            'total_watch_seconds' => $int('total_watch_seconds'),
            'position_seconds'    => $int('position_seconds'),
            'max_playback_rate'   => (float) ($r['max_playback_rate'] ?? 0),
            'watch_percent'       => $int('watch_percent'),
            'play_count'          => $int('play_count'),
            'first_viewed_at'     => $stamp('first_viewed_at'),
            'first_played_at'     => $stamp('first_played_at'),
            'last_viewed_at'      => $stamp('last_viewed_at'),
            'completed_at'        => $stamp('completed_at'),
            'intervals'           => json_decode($r['intervals'] ?? '[]', true) ?: [],
            'sessions'            => json_decode($r['sessions'] ?? '{}', true) ?: [],
        ];
    }
}
