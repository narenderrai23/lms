<?php

namespace Modules\Attendance\Services;

use Carbon\Carbon;
use Modules\Attendance\Models\AttendancePunch;
use Modules\Attendance\Models\StudentAttendance;

/**
 * Turns a day's raw biometric punches into a student_attendances row.
 *
 * Rules:
 *  - check_in  = first punch of the day, check_out = last punch of the day
 *    (a single punch means no checkout, so no time can be credited yet);
 *  - worked >= attendance.full_day_minutes  → Present;
 *  - worked >= attendance.half_day_minutes  → Half Day;
 *  - anything less (or no punches)          → Absent.
 *
 * Every day is rebuilt from the punches; there is no manual override to protect.
 */
class AttendanceCalculator
{
    public function recompute(int $studentId, Carbon|string $date): StudentAttendance
    {
        $day = Carbon::parse($date)->startOfDay();

        // Not updateOrCreate: the date cast stores "Y-m-d 00:00:00", which a
        // plain where('date', 'Y-m-d') match would miss (e.g. on sqlite).
        $row = StudentAttendance::withTrashed()
            ->where('student_id', $studentId)
            ->whereDate('date', $day->toDateString())
            ->first();

        $punches = AttendancePunch::where('student_id', $studentId)
            ->whereBetween('punched_at', [$day, $day->copy()->endOfDay()])
            ->orderBy('punched_at')
            ->get();

        $checkIn  = $punches->first()?->punched_at;
        $checkOut = $punches->count() > 1 ? $punches->last()->punched_at : null;

        // Carbon 3 returns a float here; cast so statusFor(int) and the
        // worked_minutes column don't take an implicit lossy conversion.
        $worked = ($checkIn && $checkOut) ? (int) $checkIn->diffInMinutes($checkOut) : 0;

        $row ??= new StudentAttendance(['student_id' => $studentId, 'date' => $day->toDateString()]);

        $row->fill([
            'check_in'       => $checkIn,
            'check_out'      => $checkOut,
            'worked_minutes' => $worked,
            'status'         => $this->statusFor($worked),
        ])->save();

        if ($row->trashed()) {
            $row->restore();
        }

        return $row;
    }

    public function statusFor(int $workedMinutes): int
    {
        if ($workedMinutes >= (int) config('attendance.full_day_minutes')) {
            return StudentAttendance::STATUS_PRESENT;
        }

        if ($workedMinutes >= (int) config('attendance.half_day_minutes')) {
            return StudentAttendance::STATUS_HALF_DAY;
        }

        return StudentAttendance::STATUS_ABSENT;
    }
}
