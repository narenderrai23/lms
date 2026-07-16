<?php

namespace Modules\Backup\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Runs `backup:run` (spatie/laravel-backup) off the request, on the queue.
 *
 * The admin backup page used to call Artisan::call('backup:run') synchronously,
 * which blocks the HTTP request and times out once the database + media grow.
 * This job moves it onto the (Redis) queue; BackupController dispatches it and the
 * BackupManager Vue island polls the RUNNING_KEY / RESULT_KEY cache flags below
 * (via BackupController@status) to show progress and the outcome.
 *
 * ShouldBeUnique keeps two concurrent runs from stacking if the button is
 * double-clicked or a second admin triggers one while the first is mid-flight.
 */
class RunBackupJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Cache key: truthy while a backup is queued or running (drives the UI spinner). */
    public const RUNNING_KEY = 'backup:running';

    /** Cache key: the last run's outcome — ['ok' => bool, 'message' => string, 'at' => iso8601]. */
    public const RESULT_KEY = 'backup:last_result';

    /** Backups can be slow; give the job room and don't auto-retry a heavy run. */
    public int $timeout = 1800;

    public int $tries = 1;

    /** Only ever one queued/running backup at a time. */
    public int $uniqueFor = 1800;

    public function uniqueId(): string
    {
        return 'run-backup';
    }

    public function handle(): void
    {
        try {
            $exitCode = Artisan::call('backup:run');
            $output = Artisan::output();

            Log::info("[backup] backup:run finished (exit {$exitCode}) from admin interface\n".$output);

            if ($exitCode !== 0) {
                throw new \RuntimeException('backup:run exited with code '.$exitCode);
            }

            $this->recordResult(true, 'Backup completed successfully.');
        } finally {
            Cache::forget(self::RUNNING_KEY);
        }
    }

    /**
     * Queue failure hook — clears the running flag and records the error so the
     * UI stops spinning and can show why it failed.
     */
    public function failed(Throwable $e): void
    {
        Log::error('[backup] backup:run failed: '.$e->getMessage());
        $this->recordResult(false, $e->getMessage());
        Cache::forget(self::RUNNING_KEY);
    }

    private function recordResult(bool $ok, string $message): void
    {
        Cache::put(self::RESULT_KEY, [
            'ok' => $ok,
            'message' => $message,
            'at' => now()->toIso8601String(),
        ], now()->addDay());
    }
}
