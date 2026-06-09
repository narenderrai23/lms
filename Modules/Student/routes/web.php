<?php

use Illuminate\Support\Facades\Route;
use Modules\Student\Http\Controllers\Backend\StudentsController;
use Modules\Student\Http\Controllers\Portal\LoggedInDevicesController;

/*
|--------------------------------------------------------------------------
| Student Module Web Routes
|--------------------------------------------------------------------------
*/

require __DIR__.'/auth.php';

// ── Authenticated student routes ──────────────────────────────────────
Route::prefix('student')->name('student.')->middleware(['web', 'auth.guard:student'])->group(function () {
    Route::get('dashboard', fn () => view('student::portal.dashboard'))->name('dashboard');

    // ── Logged In Devices (active browser sessions) ──────────────────
    Route::get('devices', [LoggedInDevicesController::class, 'index'])->name('devices.index');
    Route::post('devices/send-otp', [LoggedInDevicesController::class, 'sendOtp'])->name('devices.send-otp');
    Route::post('devices/logout-others', [LoggedInDevicesController::class, 'logoutOthers'])->name('devices.logout-others');
    Route::post('devices/logout-all', [LoggedInDevicesController::class, 'logoutAll'])->name('devices.logout-all');
});

// ── Admin backend — manage students (web guard + view_backend) ────────────────
Route::prefix('admin')->name('backend.')->middleware(['web', 'auth', 'can:view_backend'])->group(function () {
    $module = 'students';
    Route::get("{$module}/centers",     [StudentsController::class, 'centersAjax'])->name("{$module}.centers");
    Route::get("{$module}/courses",     [StudentsController::class, 'coursesAjax'])->name("{$module}.courses");
    Route::get("{$module}/index_data",  [StudentsController::class, 'index_data'])->name("{$module}.index_data");
    Route::get("{$module}/index_list",  [StudentsController::class, 'index_list'])->name("{$module}.index_list");
    Route::get("{$module}/trashed",     [StudentsController::class, 'trashed'])->name("{$module}.trashed");
    Route::patch("{$module}/bulk-restore", [StudentsController::class, 'bulkRestore'])->name("{$module}.bulk-restore");
    Route::delete("{$module}/bulk-force-delete", [StudentsController::class, 'bulkForceDelete'])->name("{$module}.bulk-force-delete");
    Route::patch("{$module}/{id}/restore", [StudentsController::class, 'restore'])->name("{$module}.restore");
    Route::delete("{$module}/{id}/force-delete", [StudentsController::class, 'forceDelete'])->name("{$module}.force-delete");
    Route::resource($module, StudentsController::class);
});
