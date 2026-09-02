<?php

namespace Modules\Backup\Controllers;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Modules\Backup\Jobs\RunBackupJob;

class BackupController extends Controller
{
    // ── Page ─────────────────────────────────────────────────────────────────

    /**
     * Render the backup manager page (Vue island host).
     *
     * Passes the initial payload as a JSON blob embedded in the Blade view;
     * the Vue component reads it on mount and polls /api endpoints for updates.
     */
    public function index()
    {
        Gate::authorize('view_backups');

        $initial = [
            'backups'     => $this->backupList(),
            'running'     => (bool) Cache::get(RunBackupJob::RUNNING_KEY),
            'runningType' => Cache::get(RunBackupJob::RUNNING_TYPE_KEY),
            'lastResult'  => Cache::get(RunBackupJob::RESULT_KEY),
            'types'       => $this->backupTypes(),
            'defaultType' => RunBackupJob::TYPE_FULL,
            'canCreate'  => auth()->user()?->can('add_backups') ?? false,
            'canDelete'  => auth()->user()?->can('delete_backups') ?? false,
            'demoMode'   => demo_mode(),
            'urls'       => [
                'status'   => route('backend.backups.status'),
                'store'    => route('backend.backups.store'),
                'destroy'  => route('backend.backups.destroy', '__FILE__'),
                'download' => route('backend.backups.download', '__FILE__'),
            ],
            'labels' => [
                'title'           => __('Backup'),
                'create'          => __('Create Backup'),
                'queuing'         => __('Queuing…'),
                'file'            => __('File'),
                'size'            => __('Size'),
                'date'            => __('Date'),
                'age'             => __('Age'),
                'action'          => __('Action'),
                'download'        => __('Download'),
                'delete'          => __('Delete'),
                'no_backups'      => __('No backup has been created yet!'),
                'confirm_delete'  => __('Delete this backup file?'),
                'in_progress'     => __('Backup in progress… this page updates automatically when it finishes.'),
                'in_progress_typed' => __(':type in progress… this page updates automatically when it finishes.'),
                'demo_disabled'   => __('Backup creation is disabled in demo mode.'),
                'type'            => __('Backup type'),
            ],
        ];

        logUserAccess('Backup List');

        return view('backup::backup-manager', compact('initial'));
    }

    // ── JSON API (consumed by the Vue island) ────────────────────────────────

    /**
     * GET /admin/backups/status
     * Returns current running flag, last result, and fresh backup list.
     * Polled every 5 s while a backup is in flight.
     */
    public function status(): JsonResponse
    {
        Gate::authorize('view_backups');

        return response()->json([
            'running'     => (bool) Cache::get(RunBackupJob::RUNNING_KEY),
            'runningType' => Cache::get(RunBackupJob::RUNNING_TYPE_KEY),
            'lastResult'  => Cache::get(RunBackupJob::RESULT_KEY),
            'backups'     => $this->backupList(),
        ]);
    }

    /**
     * POST /admin/backups
     * Queue a new backup job.
     */
    public function store(Request $request): JsonResponse
    {
        Gate::authorize('add_backups');

        if (demo_mode()) {
            return response()->json([
                'error' => __('Backup creation is disabled in demo mode.'),
            ], 403);
        }

        $validated = $request->validate([
            'type' => ['sometimes', 'string', Rule::in(RunBackupJob::TYPES)],
        ]);

        $type = $validated['type'] ?? RunBackupJob::TYPE_FULL;

        if (Cache::get(RunBackupJob::RUNNING_KEY)) {
            return response()->json([
                'notice' => __('A backup is already in progress.'),
            ]);
        }

        // Flag as running immediately — the worker may not pick up the job for a
        // few seconds, but the UI should start spinning right away.
        Cache::put(RunBackupJob::RUNNING_KEY, true, now()->addMinutes(35));
        Cache::put(RunBackupJob::RUNNING_TYPE_KEY, $type, now()->addMinutes(35));
        Cache::forget(RunBackupJob::RESULT_KEY);

        RunBackupJob::dispatch($type);

        logUserAccess('Backup Create (queued) | '.$type);

        return response()->json([
            'notice' => __(':type queued. It will appear in the list once it finishes.', [
                'type' => RunBackupJob::label($type),
            ]),
            'runningType' => $type,
        ]);
    }

    /**
     * DELETE /admin/backups/{file_name}
     * Delete a backup zip.
     */
    public function destroy(string $file_name): JsonResponse
    {
        Gate::authorize('delete_backups');

        // Guard against path traversal.
        if ($file_name !== basename($file_name)) {
            return response()->json(['error' => __('Invalid file name.')], 422);
        }

        $disk = Storage::disk('local');
        $file = config('backup.backup.name').'/'.$file_name;

        if (! $disk->exists($file)) {
            return response()->json(['error' => __("The backup file doesn't exist.")], 404);
        }

        $disk->delete($file);
        logUserAccess('Backup Delete | '.$file_name);

        return response()->json([
            'notice'  => __(':file deleted successfully.', ['file' => $file_name]),
            'backups' => $this->backupList(),
        ]);
    }

    /**
     * GET /admin/backups/download/{file_name}
     * Stream the zip to the browser (unchanged from before).
     */
    public function download(string $file_name)
    {
        Gate::authorize('view_backups');

        $disk = Storage::disk('local');
        $file = config('backup.backup.name').'/'.$file_name;

        if ($disk->exists($file)) {
            logUserAccess('Backup Download | '.$file_name);

            return Storage::disk('local')->download($file);
        }

        logUserAccess('Backup Download (not found) | '.$file_name);
        abort(404, "The backup file doesn't exist.");
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    /**
     * The backup kinds offered in the UI, in menu order.
     *
     * "files" maps to `backup:run --only-files`, which covers everything in
     * config('backup.backup.source.files.include') — base_path() minus .git,
     * vendor and node_modules — so it includes storage/ and public uploads.
     *
     * @return array<int, array{value: string, label: string}>
     */
    private function backupTypes(): array
    {
        return array_map(
            fn (string $type) => ['value' => $type, 'label' => RunBackupJob::label($type)],
            RunBackupJob::TYPES
        );
    }

    /** Build the backup-file list array (newest first). */
    private function backupList(): array
    {
        $disk  = Storage::disk('local');
        $items = [];

        foreach ($disk->files(config('backup.backup.name')) as $f) {
            if (substr($f, -4) !== '.zip' || ! $disk->exists($f)) {
                continue;
            }

            $items[] = [
                'file_name'    => str_replace(config('backup.backup.name').'/', '', $f),
                'file_size'    => humanFilesize($disk->size($f)),
                'date_created' => Carbon::createFromTimestamp($disk->lastModified($f))->isoFormat('llll'),
                'date_ago'     => Carbon::createFromTimestamp($disk->lastModified($f))->diffForHumans(Carbon::now()),
            ];
        }

        return array_reverse($items);
    }
}
