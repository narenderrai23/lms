<?php

namespace Modules\Course\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Modules\Course\Jobs\SyncWatchHistoryJob;
use Modules\Course\Services\WatchRedisStore;

/**
 * Health check for the video-watch sync pipeline.
 *
 * The hot path buffers every heartbeat in Redis and only the queued
 * SyncWatchHistoryJob drains it to MySQL — so if Horizon (or the scheduler)
 * stalls, watch state silently piles up in the `dirty_watch_keys` set and, once
 * the hashes hit their TTL, is lost. This command surfaces that backlog so it
 * can be alerted on, and (with --heal) dispatches a sync run to catch up.
 *
 *   php artisan watch:health                 # print backlog, warn past threshold
 *   php artisan watch:health --heal          # also dispatch SyncWatchHistoryJob
 *   php artisan watch:health --threshold=500 # custom warn threshold
 *
 * Scheduled every 5 minutes (routes/console.php) to log a warning when the
 * backlog is abnormally large — the signal that the worker is down.
 */
class WatchHealthCommand extends Command
{
    protected $signature = 'watch:health
        {--heal : Dispatch a SyncWatchHistoryJob to drain the backlog now}
        {--threshold=1000 : Backlog size above which this reports a problem}';

    protected $description = 'Report (and optionally drain) the buffered video-watch backlog in Redis';

    public function handle(): int
    {
        $backlog   = (int) Redis::scard(WatchRedisStore::DIRTY_SET);
        $threshold = (int) $this->option('threshold');
        $unhealthy = $backlog > $threshold;

        $this->line("dirty_watch_keys backlog: {$backlog} (threshold {$threshold})");

        if ($unhealthy) {
            $this->warn('Backlog above threshold — the sync worker (Horizon) may be down or falling behind.');
            Log::warning('[watch-health] watch-sync backlog high', [
                'backlog'   => $backlog,
                'threshold' => $threshold,
            ]);
        } else {
            $this->info('Watch-sync pipeline healthy.');
        }

        if ($this->option('heal')) {
            SyncWatchHistoryJob::dispatch();
            $this->line('Dispatched SyncWatchHistoryJob to drain the backlog.');
        }

        // Non-zero exit when unhealthy so external monitors can alert on it.
        return $unhealthy ? self::FAILURE : self::SUCCESS;
    }
}
