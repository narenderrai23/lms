<?php

use Illuminate\Support\Facades\Route;
use Modules\Trainer\Http\Controllers\Backend\TrainersController;
use Modules\Trainer\Http\Controllers\Portal\LoggedInDevicesController;
use Modules\Trainer\Http\Controllers\Portal\ModuleUnlocksController;
use Modules\Assessment\Http\Controllers\Trainer\AssessmentRetakesController;

/*
|--------------------------------------------------------------------------
| Trainer Module Web Routes
|--------------------------------------------------------------------------
*/

require __DIR__.'/auth.php';

// ── Authenticated trainer routes ──────────────────────────────────────
Route::prefix('trainer')->name('trainer.')->middleware(['web', 'auth.guard:trainer'])->group(function () {
    Route::get('dashboard', fn () => view('trainer::portal.dashboard'))->name('dashboard');

    // ── Assessment Test retakes ────────────────────────────────────────
    Route::get('retakes', [AssessmentRetakesController::class, 'index'])->name('retakes.index');
    Route::post('retakes', [AssessmentRetakesController::class, 'store'])->name('retakes.store');
    Route::delete('retakes/{grant}', [AssessmentRetakesController::class, 'destroy'])->whereNumber('grant')->name('retakes.destroy');

    // ── Per-student module unlocks ─────────────────────────────────────
    Route::get('module-unlocks', [ModuleUnlocksController::class, 'index'])->name('module-unlocks.index');
    Route::get('module-unlocks/{enrollment}', [ModuleUnlocksController::class, 'show'])->whereNumber('enrollment')->name('module-unlocks.show');
    Route::post('module-unlocks/{enrollment}/toggle', [ModuleUnlocksController::class, 'toggle'])->whereNumber('enrollment')->name('module-unlocks.toggle');

    // Logged In Devices (active sessions for the current trainer)
    Route::get('devices', [LoggedInDevicesController::class, 'index'])->name('devices.index');
    Route::post('devices/logout-others', [LoggedInDevicesController::class, 'logoutOthers'])->name('devices.logout-others');
    Route::post('devices/logout-all', [LoggedInDevicesController::class, 'logoutAll'])->name('devices.logout-all');
});

// ── Admin backend — manage trainers ──────────────────────────────────────────
Route::prefix('admin')->name('backend.')->middleware(['web', 'auth', 'can:view_backend'])->group(function () {
    $module = 'trainers';
    Route::get("{$module}/center-assignments", [TrainersController::class, 'centerAssignments'])->name("{$module}.center-assignments");
    Route::get("{$module}/index_data",  [TrainersController::class, 'index_data'])->name("{$module}.index_data");
    Route::get("{$module}/index_list",  [TrainersController::class, 'index_list'])->name("{$module}.index_list");
    Route::get("{$module}/trashed",     [TrainersController::class, 'trashed'])->name("{$module}.trashed");
    Route::patch("{$module}/bulk-restore", [TrainersController::class, 'bulkRestore'])->name("{$module}.bulk-restore");
    Route::delete("{$module}/bulk-force-delete", [TrainersController::class, 'bulkForceDelete'])->name("{$module}.bulk-force-delete");
    Route::patch("{$module}/{id}/restore", [TrainersController::class, 'restore'])->name("{$module}.restore");
    Route::delete("{$module}/{id}/force-delete", [TrainersController::class, 'forceDelete'])->name("{$module}.force-delete");
    Route::resource($module, TrainersController::class);
});
