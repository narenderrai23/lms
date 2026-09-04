<?php

namespace Modules\Attendance\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Modules\Attendance\Models\StudentAttendance;


class AttendanceCalendarController extends Controller
{
    public function index(Request $request): View
    {
        $student = Auth::guard('student')->user();

        
        $monthStart = $this->parseMonth((string) $request->query('month', ''));
        $monthEnd   = $monthStart->copy()->endOfMonth();

       

        $records = StudentAttendance::where('student_id', $student->id)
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

        return view('attendance::portal.calendar', [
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
        ]);
    }

    
    private function isOffDay(Carbon $date): bool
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
               
            }
        }

        return now()->startOfMonth();
    }
}
