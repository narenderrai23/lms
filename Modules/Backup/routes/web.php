<?php

use Illuminate\Support\Facades\Route;
use Modules\Backup\Controllers\BackupController;

/*
|--------------------------------------------------------------------------
| Backup Module Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['web', 'auth'])->prefix('admin')->name('backend.')->group(function () {

    $module_name = 'backups';

    // Vue island host page
    Route::get($module_name, [BackupController::class, 'index'])->name("{$module_name}.index");

    // JSON API endpoints consumed by the Vue island
    Route::get("{$module_name}/status",              [BackupController::class, 'status'])->name("{$module_name}.status");
    Route::post($module_name,                        [BackupController::class, 'store'])->name("{$module_name}.store");
    Route::delete("{$module_name}/{file_name}",      [BackupController::class, 'destroy'])->name("{$module_name}.destroy");

    // Binary download (unchanged — plain GET, returns a streamed file)
    Route::get("{$module_name}/download/{file_name}", [BackupController::class, 'download'])->name("{$module_name}.download");
});
