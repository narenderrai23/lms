<?php

namespace Modules\Attendance\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Modules\Attendance\Services\MonthlyAttendance;


class AttendanceCalendarController extends Controller
{
    public function index(Request $request, MonthlyAttendance $month): View
    {
        $student = Auth::guard('student')->user();

        return view('attendance::portal.calendar', $month->for(
            $student->id,
            (string) $request->query('month', ''),
        ));
    }
}
