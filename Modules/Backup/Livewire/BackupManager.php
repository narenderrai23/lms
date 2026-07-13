<?php

namespace Modules\Backup\Livewire;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Modules\Backup\Jobs\RunBackupJob;

/**
 * Full-page Livewire manager for database/file backups.
 *
 * Replaces BackupController@index and its synchronous @create: creating a backup
 * now dispatches {@see RunBackupJob} to the queue instead of running
 * `backup:run` inside the request, so large backups no longer time out. While a
 * job is queued/running the view polls this component (wire:poll) and shows a
 * spinner; the fresh backup appears in the list once the job clears its flag.
 *
 * Downloads still go through BackupController@download (a plain GET link); listing,
 * creating and deleting are handled here.
 */
class BackupManager extends Component
{
    public ?string $notice = null;

    public ?string $error = null;

    public function mount(): void
    {
        Gate::authorize('view_backups');
    }

    /** Truthy while a backup is queued or running. */
    #[Computed]
    public function running(): bool
    {
        return (bool) Cache::get(RunBackupJob::RUNNING_KEY);
    }

    /** Outcome of the most recent run — ['ok' => bool, 'message' => string, 'at' => iso8601] or null. */
    #[Computed]
    public function lastResult(): ?array
    {
        return Cache::get(RunBackupJob::RESULT_KEY);
    }

    /**
     * Existing backup zips (newest first) with human-friendly size + dates.
     * Same shape the old controller index built.
     *
     * @return array<int, array<string, mixed>>
     */
    #[Computed]
    public function backups(): array
    {
        $disk = Storage::disk('local');
        $items = [];

        foreach ($disk->files(config('backup.backup.name')) as $f) {
            if (substr($f, -4) !== '.zip' || ! $disk->exists($f)) {
                continue;
            }

            $items[] = [
                'file_name' => str_replace(config('backup.backup.name').'/', '', $f),
                'file_size' => humanFilesize($disk->size($f)),
                'date_created' => Carbon::createFromTimestamp($disk->lastModified($f))->isoFormat('llll'),
                'date_ago' => Carbon::createFromTimestamp($disk->lastModified($f))->diffForHumans(Carbon::now()),
            ];
        }

        return array_reverse($items);
    }

    /** Queue a new backup (idempotent while one is already in flight). */
    public function createBackup(): void
    {
        Gate::authorize('add_backups');

        $this->notice = $this->error = null;

        if (demo_mode()) {
            $this->error = __('Backup creation is disabled in demo mode.');

            return;
        }

        // Read the cache directly (not the memoized computed) so setting the flag
        // below is reflected in this same render.
        if (Cache::get(RunBackupJob::RUNNING_KEY)) {
            $this->notice = __('A backup is already in progress.');

            return;
        }

        // Flag it running immediately so the UI spins even before a worker picks
        // it up; the job clears this flag when it finishes (or fails).
        Cache::put(RunBackupJob::RUNNING_KEY, true, now()->addMinutes(35));
        Cache::forget(RunBackupJob::RESULT_KEY);
        // Bust the memoized computeds so this render shows the running state.
        unset($this->running, $this->lastResult);

        RunBackupJob::dispatch();

        logUserAccess('Backup Create (queued)');

        $this->notice = __('Backup queued. It will appear in the list once it finishes.');
    }

    /** Delete a backup zip. */
    public function deleteBackup(string $fileName): void
    {
        Gate::authorize('delete_backups');

        $this->notice = $this->error = null;

        // Guard against path traversal — only a bare file name is allowed.
        if ($fileName !== basename($fileName)) {
            $this->error = __('Invalid file name.');

            return;
        }

        $disk = Storage::disk('local');
        $file = config('backup.backup.name').'/'.$fileName;

        if (! $disk->exists($file)) {
            $this->error = __("The backup file doesn't exist.");

            return;
        }

        $disk->delete($file);
        logUserAccess('Backup Delete | '.$fileName);

        $this->notice = __(':file deleted successfully.', ['file' => $fileName]);
    }

    public function render()
    {
        return view('backup::livewire.backup-manager')
            ->extends('backend.layouts.app')
            ->section('content')
            ->title(__('Backup'));
    }
}
