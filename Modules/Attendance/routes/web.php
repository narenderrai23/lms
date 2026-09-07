<?php

use Illuminate\Support\Facades\Route;
use Modules\Attendance\Http\Controllers\AttendancesController;
use Modules\Attendance\Http\Controllers\Portal\AttendanceCalendarController;
use Modules\Attendance\Http\Controllers\Trainer\StudentAttendanceController;


Route::group(['as' => 'backend.', 'middleware' => ['web', 'auth', 'can:view_backend'], 'prefix' => 'admin'], function () {
    Route::get('attendances', [AttendancesController::class, 'index'])->name('attendances.index');
    Route::get('attendances/{id}', [AttendancesController::class, 'show'])->whereNumber('id')->name('attendances.show');
    Route::post('attendances/sync', [AttendancesController::class, 'sync'])->name('attendances.sync');
    Route::post('attendances/{id}/recalculate', [AttendancesController::class, 'recalculate'])->whereNumber('id')->name('attendances.recalculate');
});


Route::prefix('student/portal')->name('student.portal.')->middleware(['web', 'auth.guard:student'])->group(function () {
    Route::get('attendance/calendar', [AttendanceCalendarController::class, 'index'])->name('attendance.calendar');
});


// ── Trainer portal — the biometric attendance of the trainer's own students ──
Route::prefix('trainer')->name('trainer.')->middleware(['web', 'auth.guard:trainer'])->group(function () {
    Route::get('attendance', [StudentAttendanceController::class, 'index'])
        ->middleware('can:view_student_attendance')->name('attendance.index');
    Route::get('attendance/{student}', [StudentAttendanceController::class, 'show'])
        ->whereNumber('student')->middleware('can:view_student_attendance')->name('attendance.show');
});
