<?php

use Illuminate\Support\Facades\Route;
use Modules\Trainer\Http\Controllers\Backend\TrainersController;
use Modules\Trainer\Http\Controllers\Portal\CertificationController;
use Modules\Trainer\Http\Controllers\Portal\ClassSessionsController;
use Modules\Trainer\Http\Controllers\Portal\DashboardController;
use Modules\Trainer\Http\Controllers\Portal\LoggedInDevicesController;
use Modules\Trainer\Http\Controllers\Portal\ModuleUnlocksController;
use Modules\Trainer\Http\Controllers\Portal\MyCentersController;
use Modules\Trainer\Http\Controllers\Portal\StudentJourneyController;
use Modules\Trainer\Http\Controllers\Portal\StudentLoginController;
use Modules\Trainer\Http\Controllers\Portal\StudentsController;
use Modules\Assessment\Http\Controllers\Trainer\AssessmentRetakesController;

/*
|--------------------------------------------------------------------------
| Trainer Module Web Routes
|--------------------------------------------------------------------------
*/

require __DIR__.'/auth.php';

// ── Authenticated trainer routes ──────────────────────────────────────
Route::prefix('trainer')->name('trainer.')->middleware(['web', 'auth.guard:trainer'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ── My Centers (centers this trainer is assigned to) ───────────────
    Route::get('centers', [MyCentersController::class, 'index'])->name('centers.index');

    // ── Students (roster across the trainer's centers) ─────────────────
    Route::get('students', [StudentsController::class, 'index'])->name('students.index');

    // Mint a one-time link that signs the trainer into one of their own
    // students' accounts; completed by the public magic-link.complete endpoint.
    Route::post('students/{student}/login-link', [StudentLoginController::class, 'store'])
        ->whereNumber('student')->name('students.login-link');

    // ── Monitor Students (Journey) ─────────────────────────────────────
    Route::get('journey', [StudentJourneyController::class, 'index'])->name('journey.index');
    Route::get('journey/{enrollment}', [StudentJourneyController::class, 'show'])->whereNumber('enrollment')->name('journey.show');

    // ── Theory Classes (schedule + attendance) ─────────────────────────
    Route::get('classes', [ClassSessionsController::class, 'index'])->name('classes.index');
    Route::get('classes/create', [ClassSessionsController::class, 'create'])->name('classes.create');
    Route::post('classes', [ClassSessionsController::class, 'store'])->name('classes.store');
    Route::get('classes/{session}', [ClassSessionsController::class, 'show'])->whereNumber('session')->name('classes.show');
    Route::patch('classes/{session}/status', [ClassSessionsController::class, 'updateStatus'])->whereNumber('session')->name('classes.status');
    Route::post('classes/{session}/attendance', [ClassSessionsController::class, 'saveAttendance'])->whereNumber('session')->name('classes.attendance');
    Route::delete('classes/{session}', [ClassSessionsController::class, 'destroy'])->whereNumber('session')->name('classes.destroy');

    // ── Evaluation & Certification ─────────────────────────────────────
    Route::get('certificates', [CertificationController::class, 'index'])->name('certificates.index');
    Route::post('certificates', [CertificationController::class, 'store'])->name('certificates.store');
    Route::get('certificates/{certificate}', [CertificationController::class, 'show'])->whereNumber('certificate')->name('certificates.show');
    Route::delete('certificates/{certificate}', [CertificationController::class, 'destroy'])->whereNumber('certificate')->name('certificates.revoke');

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
