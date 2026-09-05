<?php

namespace Modules\Attendance\Http\Controllers;

use App\Authorizable;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Attendance\Models\StudentAttendance;
use Modules\Attendance\Services\AttendanceCalculator;
use Modules\Center\Models\Center;


class AttendancesController extends Controller
{
    use Authorizable;

    public function __construct()
    {
        
        $this->setAbilities([
            'index'       => 'view',
            'show'        => 'view',
            'recalculate' => 'edit',
        ]);
    }

    public function index(Request $request): View
    {
        $from = $request->filled('from') ? Carbon::parse($request->input('from')) : now()->startOfMonth();
        $to   = $request->filled('to') ? Carbon::parse($request->input('to')) : now();

        $query = StudentAttendance::with('student:id,name,enrollment_number,biometric_id,center_id')
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->when($request->filled('student'), function ($q) use ($request) {
                $term = trim($request->input('student'));
                $q->whereHas('student', fn ($s) => $s
                    ->where('name', 'LIKE', "%{$term}%")
                    ->orWhere('enrollment_number', 'LIKE', "%{$term}%")
                    ->orWhere('biometric_id', 'LIKE', "%{$term}%"));
            })
            ->when($request->filled('center_id'), fn ($q) => $q->whereHas(
                'student',
                fn ($s) => $s->where('center_id', $request->integer('center_id'))
            ))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->integer('status')));

        $summary = (clone $query)
            ->reorder()
            ->selectRaw('status, COUNT(*) as n')
            ->groupBy('status')
            ->pluck('n', 'status');

        $attendances = $query
            ->orderByDesc('date')
            ->orderBy('student_id')
            ->paginate(30)
            ->withQueryString();

        $centers = Center::orderBy('name')->get(['id', 'name']);

        logUserAccess('Student Attendance List');

        return view('attendance::backend.attendances.index', compact('attendances', 'centers', 'summary', 'from', 'to'));
    }

    public function show(int $id): View
    {
        $attendance = StudentAttendance::with('student:id,name,enrollment_number,biometric_id')->findOrFail($id);
        $punches = $attendance->punches()->get();

        logUserAccess('Student Attendance Show');

        return view('attendance::backend.attendances.show', compact('attendance', 'punches'));
    }

    /** Rebuild the day from the raw machine punches. */
    public function recalculate(int $id, AttendanceCalculator $calculator): RedirectResponse
    {
        $attendance = StudentAttendance::findOrFail($id);

        $calculator->recompute($attendance->student_id, $attendance->date);

        flash(__('Attendance recalculated from punches.'))->success();

        return redirect()->route('backend.attendances.show', $attendance->id);
    }
}
