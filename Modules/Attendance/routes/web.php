<?php

use Illuminate\Support\Facades\Route;
use Modules\Attendance\Http\Controllers\AttendancesController;
use Modules\Attendance\Http\Controllers\Portal\AttendanceCalendarController;


Route::group(['as' => 'backend.', 'middleware' => ['web', 'auth', 'can:view_backend'], 'prefix' => 'admin'], function () {
    Route::get('attendances', [AttendancesController::class, 'index'])->name('attendances.index');
    Route::get('attendances/{id}', [AttendancesController::class, 'show'])->whereNumber('id')->name('attendances.show');
    Route::get('attendances/{id}/edit', [AttendancesController::class, 'edit'])->whereNumber('id')->name('attendances.edit');
    Route::put('attendances/{id}', [AttendancesController::class, 'update'])->whereNumber('id')->name('attendances.update');
    Route::post('attendances/{id}/recalculate', [AttendancesController::class, 'recalculate'])->whereNumber('id')->name('attendances.recalculate');
});


Route::prefix('student/portal')->name('student.portal.')->middleware(['web', 'auth.guard:student'])->group(function () {
    Route::get('attendance/calendar', [AttendanceCalendarController::class, 'index'])->name('attendance.calendar');
});
