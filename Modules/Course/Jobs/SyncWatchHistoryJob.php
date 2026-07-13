<?php

namespace Modules\Course\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Modules\Course\Services\WatchRedisStore;
use Modules\Course\Services\WatchSync;

/**
 * Drains the Redis `dirty_watch_keys` set and bulk-UPSERTs the buffered watch
 * hashes into MySQL (content_views + content_watch_sessions). The durable tail
 * of the pipeline:
 *
 *     Redis hash + dirty set → Horizon queue → THIS job → bulk UPSERT → MySQL
 *
 * Scheduled every minute (routes/console.php) and processed on the Horizon
 * "default" queue. Idempotent — reprocessing a member is a no-op UPSERT — and
 * ShouldBeUnique so overlapping ticks don't double-run. Members are removed from
 * the dirty set only AFTER a successful persist, so a crash mid-run re-syncs next
 * tick rather than losing data. Hashes are left in place (with their TTL) so
 * in-progress viewings keep accumulating.
 */
class SyncWatchHistoryJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Cap members processed per run so a backlog can't make one job run forever. */
    private const MAX_PER_RUN = 5000;

    /** Rows per bulk UPSERT batch. */
    private const CHUNK = 500;

    public int $tries = 3;

    public int $timeout = 120;

    /** Unique lock lifetime (seconds) — a stuck run auto-releases. */
    public int $uniqueFor = 300;

    public function uniqueId(): string
    {
        return 'sync-watch-history';
    }

    public function handle(): void
    {
        $members = array_slice(WatchRedisStore::dirtyMembers(), 0, self::MAX_PER_RUN);
        if (empty($members)) {
            return;
        }

        $now = now()->getTimestamp();
        $synced = 0;

        foreach (array_chunk($members, self::CHUNK) as $chunk) {
            $states = [];
            $done   = [];

            foreach ($chunk as $member) {
                $state = WatchRedisStore::readState($member);
                if ($state && ! empty($state['enrollment_id']) && ! empty($state['content_id'])) {
                    $states[] = $state;
                }
                // A member with an expired/empty hash is still cleared from the set.
                $done[] = $member;
            }

            if ($states) {
                WatchSync::persist($states, $now);
                $synced += count($states);
            }

            // Only after a successful persist do we un-dirty the members.
            WatchRedisStore::clearDirty($done);
        }

        Log::info('[watch-sync] flushed watch history to MySQL', [
            'members' => count($members),
            'synced'  => $synced,
        ]);
    }
}
