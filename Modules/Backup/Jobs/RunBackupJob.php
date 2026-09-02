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
use InvalidArgumentException;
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
 * uniqueId() is deliberately independent of $type — one backup at a time, whatever
 * kind it is.
 */
class RunBackupJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Database dump + application files. */
    public const TYPE_FULL = 'full';

    /** Database dump only — `backup:run --only-db`. */
    public const TYPE_DATABASE = 'database';

    /** Application files only (no dump) — `backup:run --only-files`. */
    public const TYPE_FILES = 'files';

    /** The types the admin UI may ask for. */
    public const TYPES = [self::TYPE_FULL, self::TYPE_DATABASE, self::TYPE_FILES];

    /** Cache key: truthy while a backup is queued or running (drives the UI spinner). */
    public const RUNNING_KEY = 'backup:running';

    /** Cache key: which TYPE_* is currently queued/running, so the UI can name it. */
    public const RUNNING_TYPE_KEY = 'backup:running_type';

    /** Cache key: the last run's outcome — ['ok' => bool, 'message' => string, 'at' => iso8601]. */
    public const RESULT_KEY = 'backup:last_result';

    /** Backups can be slow; give the job room and don't auto-retry a heavy run. */
    public int $timeout = 1800;

    public int $tries = 1;

    /** Only ever one queued/running backup at a time. */
    public int $uniqueFor = 1800;

    public function __construct(public string $type = self::TYPE_FULL)
    {
        if (! in_array($this->type, self::TYPES, true)) {
            throw new InvalidArgumentException("Unknown backup type [{$this->type}].");
        }
    }

    public function uniqueId(): string
    {
        return 'run-backup';
    }

    public function handle(): void
    {
        try {
            $exitCode = Artisan::call('backup:run', $this->artisanOptions());
            $output = Artisan::output();

            Log::info("[backup] backup:run ({$this->type}) finished (exit {$exitCode}) from admin interface\n".$output);

            if ($exitCode !== 0) {
                throw new \RuntimeException('backup:run exited with code '.$exitCode);
            }

            $this->recordResult(true, self::label($this->type).' completed successfully.');
        } finally {
            Cache::forget(self::RUNNING_KEY);
            Cache::forget(self::RUNNING_TYPE_KEY);
        }
    }

    /**
     * Queue failure hook — clears the running flag and records the error so the
     * UI stops spinning and can show why it failed.
     */
    public function failed(Throwable $e): void
    {
        Log::error("[backup] backup:run ({$this->type}) failed: ".$e->getMessage());
        $this->recordResult(false, $e->getMessage());
        Cache::forget(self::RUNNING_KEY);
        Cache::forget(self::RUNNING_TYPE_KEY);
    }

    /**
     * The `backup:run` flags for this type. --only-db and --only-files cannot be
     * combined (spatie throws), so a full backup passes neither.
     *
     * @return array<string, bool>
     */
    private function artisanOptions(): array
    {
        return match ($this->type) {
            self::TYPE_DATABASE => ['--only-db' => true],
            self::TYPE_FILES => ['--only-files' => true],
            default => [],
        };
    }

    /** Human label for a type, used in result messages and the admin UI. */
    public static function label(string $type): string
    {
        return match ($type) {
            self::TYPE_DATABASE => __('Database-only backup'),
            self::TYPE_FILES => __('Files-only backup'),
            default => __('Full backup'),
        };
    }

    private function recordResult(bool $ok, string $message): void
    {
        Cache::put(self::RESULT_KEY, [
            'ok' => $ok,
            'message' => $message,
            'at' => now()->toIso8601String(),
            'type' => $this->type,
        ], now()->addDay());
    }
}
