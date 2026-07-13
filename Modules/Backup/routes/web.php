<?php

use Illuminate\Support\Facades\Route;
use Modules\Backup\Controllers\BackupController;
use Modules\Backup\Livewire\BackupManager;

/*
|--------------------------------------------------------------------------
| Backup Module Routes
|--------------------------------------------------------------------------
|
| These routes handle the backup management functionality.
| All routes are prefixed with 'admin/backups' and require authentication.
|
*/

Route::middleware(['web', 'auth'])->prefix('admin')->name('backend.')->group(function () {
    /*
     *  Backup Routes
     *
     * ---------------------------------------------------------------------
     */
    $module_name = 'backups';
    // Full-page Livewire manager: lists backups and queues new ones via RunBackupJob
    // (replaces the synchronous BackupController@index / @create).
    Route::get("{$module_name}", BackupManager::class)->name("{$module_name}.index");
    Route::get("{$module_name}/download/{file_name}", [BackupController::class, 'download'])->name("{$module_name}.download");
    Route::get("{$module_name}/delete/{file_name}", [BackupController::class, 'delete'])->name("{$module_name}.delete");
});
