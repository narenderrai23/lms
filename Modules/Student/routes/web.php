<?php

use Illuminate\Support\Facades\Route;
use Modules\Student\Http\Controllers\Backend\StudentsController;
use Modules\Student\Http\Controllers\Portal\DashboardController;
use Modules\Student\Http\Controllers\Portal\DashboardV2Controller;
use Modules\Student\Http\Controllers\Portal\LoggedInDevicesController;
use Modules\Student\Http\Controllers\Portal\ProfileController;
use Modules\Assessment\Http\Controllers\Portal\AssessmentsController;

/*
|--------------------------------------------------------------------------
| Student Module Web Routes
|--------------------------------------------------------------------------
*/

require __DIR__.'/auth.php';

// ── Authenticated student routes ──────────────────────────────────────
Route::prefix('student')->name('student.')->middleware(['web', 'auth.guard:student'])->group(function () {
    // Was an inline closure; it now needs a controller to supply the
    // performance KPI row from the shared metrics engine.
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Dashboard v2 — chart-led rebuild. Runs alongside v1 (which stays the
    // default landing page) so it can be reviewed before either replaces the
    // other. Unlike v1 this one aggregates in a controller, not in the Blade.
    Route::get('dashboard/v2', [DashboardV2Controller::class, 'index'])->name('dashboard.v2');

    // ── Assessment Tests (quizzes) ─────────────────────────────────────
    Route::prefix('quizzes')->name('quizzes.')->group(function () {
        Route::get('/', [AssessmentsController::class, 'index'])->name('index');
        Route::get('{quiz}', [AssessmentsController::class, 'show'])->whereNumber('quiz')->name('show');
        // GET is accepted too so a page refresh / back-navigation resumes the
        // in-progress attempt instead of hitting a 405. Starting a *fresh*
        // attempt still requires POST (see AssessmentsController::start()).
        Route::match(['get', 'post'], '{quiz}/start', [AssessmentsController::class, 'start'])->whereNumber('quiz')->name('start');
        // Per-question server-side check (instant feedback) — the correct option
        // is never sent to the browser before the answer is recorded in the
        // session. block() serialises requests per session so two quick answers
        // can't overwrite each other's session write.
        Route::post('{quiz}/attempts/{attempt}/answer', [AssessmentsController::class, 'answer'])->whereNumber(['quiz', 'attempt'])->middleware('throttle:120,1')->block(5, 5)->name('answer');
        Route::post('{quiz}/attempts/{attempt}/submit', [AssessmentsController::class, 'submit'])->whereNumber(['quiz', 'attempt'])->name('submit');
        Route::get('{quiz}/attempts/{attempt}', [AssessmentsController::class, 'result'])->whereNumber(['quiz', 'attempt'])->name('result');
    });

    // ── Logged In Devices (active browser sessions) ──────────────────
    Route::get('devices', [LoggedInDevicesController::class, 'index'])->name('devices.index');
    Route::post('devices/send-otp', [LoggedInDevicesController::class, 'sendOtp'])->name('devices.send-otp');
    Route::post('devices/logout-others', [LoggedInDevicesController::class, 'logoutOthers'])->name('devices.logout-others');
    Route::post('devices/logout-all', [LoggedInDevicesController::class, 'logoutAll'])->name('devices.logout-all');

    // ── Profile ───────────────────────────────────────────────────────
    Route::get('profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile',      [ProfileController::class, 'update'])->name('profile.update');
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
