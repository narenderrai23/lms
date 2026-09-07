<?php

namespace Modules\Attendance\Services;

use Carbon\Carbon;
use Modules\Attendance\Models\StudentAttendance;

/**
 * One student's biometric attendance for one month, shaped for a calendar grid:
 * the day cells plus the Present/Half Day/Absent counters above them.
 *
 * Extracted from the student portal's calendar controller so the trainer portal
 * can show the same month for any of its students without a second copy of the
 * off-day and percentage rules.
 */
class MonthlyAttendance
{
    /**
     * @param  string|null  $month  "YYYY-MM"; anything else falls back to the current month.
     * @return array<string, mixed>
     */
    public function for(int $studentId, ?string $month = null): array
    {
        $monthStart = $this->parseMonth((string) $month);
        $monthEnd   = $monthStart->copy()->endOfMonth();

        $records = StudentAttendance::where('student_id', $studentId)
            ->whereBetween('date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get(['date', 'status', 'check_in', 'check_out', 'worked_minutes']);

        $byDate = $records->keyBy(fn ($r) => $r->date->toDateString());

        $trackable = $records->reject(fn ($r) => $this->isOffDay($r->date));

        $present = $trackable->where('status', StudentAttendance::STATUS_PRESENT)->count();
        $half    = $trackable->where('status', StudentAttendance::STATUS_HALF_DAY)->count();
        $absent  = $trackable->where('status', StudentAttendance::STATUS_ABSENT)->count();
        $tracked = $present + $half + $absent;

        $percentage = $tracked > 0 ? round(($present + 0.5 * $half) / $tracked * 100, 1) : null;

        $gridStart = $monthStart->copy()->startOfWeek(Carbon::SUNDAY);
        $gridEnd   = $monthEnd->copy()->endOfWeek(Carbon::SATURDAY);

        $weeks = [];
        $week  = [];
        for ($day = $gridStart->copy(); $day->lte($gridEnd); $day->addDay()) {
            $week[] = [
                'date'     => $day->copy(),
                'inMonth'  => $day->isSameMonth($monthStart),
                'isToday'  => $day->isToday(),
                'isFuture' => $day->isFuture(),
                'isOff'    => $this->isOffDay($day),
                'record'   => $byDate->get($day->toDateString()),
            ];
            if (count($week) === 7) {
                $weeks[] = $week;
                $week = [];
            }
        }

        return [
            'monthLabel'     => $monthStart->format('F Y'),
            'prevMonth'      => $monthStart->copy()->subMonthNoOverflow()->format('Y-m'),
            'nextMonth'      => $monthStart->copy()->addMonthNoOverflow()->format('Y-m'),
            'isCurrentMonth' => $monthStart->isSameMonth(now()),
            'weeks'          => $weeks,
            'present'        => $present,
            'half'           => $half,
            'absent'         => $absent,
            'tracked'        => $tracked,
            'percentage'     => $percentage,
        ];
    }

    /** Sundays and the second Saturday are not counted towards the percentage. */
    public function isOffDay(Carbon $date): bool
    {
        if ($date->dayOfWeek === Carbon::SUNDAY) {
            return true;
        }

        return $date->dayOfWeek === Carbon::SATURDAY && (int) ceil($date->day / 7) === 2;
    }

    private function parseMonth(string $value): Carbon
    {
        if (preg_match('/^\d{4}-\d{2}$/', $value)) {
            try {
                return Carbon::createFromFormat('Y-m-d', $value.'-01')->startOfMonth();
            } catch (\Throwable $e) {
                // Fall through to the current month.
            }
        }

        return now()->startOfMonth();
    }
}
