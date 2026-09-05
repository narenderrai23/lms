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
    Route::get('dashboard', [DashboardController::class, 'index'])->middleware('can:view_dashboard')->name('dashboard');

    // ── My Centers (centers this trainer is assigned to) ───────────────
    Route::get('centers', [MyCentersController::class, 'index'])->middleware('can:view_centers')->name('centers.index');

    // ── Students (roster across the trainer's centers) ─────────────────
    Route::get('students', [StudentsController::class, 'index'])->middleware('can:view_students')->name('students.index');

    // Mint a one-time link that signs the trainer into one of their own
    // students' accounts; completed by the public magic-link.complete endpoint.
    Route::post('students/{student}/login-link', [StudentLoginController::class, 'store'])
        ->whereNumber('student')->middleware('can:login_as_students')->name('students.login-link');

    // ── Monitor Students (Journey) ─────────────────────────────────────
    Route::get('journey', [StudentJourneyController::class, 'index'])->middleware('can:view_journey')->name('journey.index');
    Route::get('journey/{enrollment}', [StudentJourneyController::class, 'show'])->whereNumber('enrollment')->middleware('can:view_journey')->name('journey.show');

    // ── Theory Classes (schedule + attendance) ─────────────────────────
    Route::get('classes', [ClassSessionsController::class, 'index'])->middleware('can:view_classes')->name('classes.index');
    Route::get('classes/create', [ClassSessionsController::class, 'create'])->middleware('can:add_classes')->name('classes.create');
    Route::post('classes', [ClassSessionsController::class, 'store'])->middleware('can:add_classes')->name('classes.store');
    Route::get('classes/{session}', [ClassSessionsController::class, 'show'])->whereNumber('session')->middleware('can:view_classes')->name('classes.show');
    Route::patch('classes/{session}/status', [ClassSessionsController::class, 'updateStatus'])->whereNumber('session')->middleware('can:edit_classes')->name('classes.status');
    Route::post('classes/{session}/attendance', [ClassSessionsController::class, 'saveAttendance'])->whereNumber('session')->middleware('can:mark_attendance')->name('classes.attendance');
    Route::delete('classes/{session}', [ClassSessionsController::class, 'destroy'])->whereNumber('session')->middleware('can:delete_classes')->name('classes.destroy');

    // ── Evaluation & Certification ─────────────────────────────────────
    Route::get('certificates', [CertificationController::class, 'index'])->middleware('can:view_certificates')->name('certificates.index');
    Route::post('certificates', [CertificationController::class, 'store'])->middleware('can:issue_certificates')->name('certificates.store');
    Route::get('certificates/{certificate}', [CertificationController::class, 'show'])->whereNumber('certificate')->middleware('can:view_certificates')->name('certificates.show');
    Route::delete('certificates/{certificate}', [CertificationController::class, 'destroy'])->whereNumber('certificate')->middleware('can:revoke_certificates')->name('certificates.revoke');

    // ── Assessment Test retakes ────────────────────────────────────────
    Route::get('retakes', [AssessmentRetakesController::class, 'index'])->middleware('can:view_retakes')->name('retakes.index');
    Route::post('retakes', [AssessmentRetakesController::class, 'store'])->middleware('can:grant_retakes')->name('retakes.store');
    Route::delete('retakes/{grant}', [AssessmentRetakesController::class, 'destroy'])->whereNumber('grant')->middleware('can:revoke_retakes')->name('retakes.destroy');

    // ── Per-student module unlocks ─────────────────────────────────────
    Route::get('module-unlocks', [ModuleUnlocksController::class, 'index'])->middleware('can:view_module_unlocks')->name('module-unlocks.index');
    Route::get('module-unlocks/{enrollment}', [ModuleUnlocksController::class, 'show'])->whereNumber('enrollment')->middleware('can:view_module_unlocks')->name('module-unlocks.show');
    Route::post('module-unlocks/{enrollment}/toggle', [ModuleUnlocksController::class, 'toggle'])->whereNumber('enrollment')->middleware('can:toggle_module_unlocks')->name('module-unlocks.toggle');

    // Logged In Devices (active sessions for the current trainer)
    Route::get('devices', [LoggedInDevicesController::class, 'index'])->middleware('can:view_devices')->name('devices.index');
    Route::post('devices/logout-others', [LoggedInDevicesController::class, 'logoutOthers'])->middleware('can:manage_devices')->name('devices.logout-others');
    Route::post('devices/logout-all', [LoggedInDevicesController::class, 'logoutAll'])->middleware('can:manage_devices')->name('devices.logout-all');
    Route::post('devices/send-otp', [LoggedInDevicesController::class, 'sendOtp'])->middleware('can:manage_devices')->name('devices.send-otp');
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
