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
            'edit'        => 'edit',
            'update'      => 'edit',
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

    public function edit(int $id): View
    {
        $attendance = StudentAttendance::with('student:id,name')->findOrFail($id);

        return view('attendance::backend.attendances.edit', compact('attendance'));
    }

    /**
     * Manual override. The row becomes source=manual so the automatic
     * recompute (new punches, close-day) leaves it alone.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $attendance = StudentAttendance::findOrFail($id);

        $data = $request->validate([
            'status'    => ['required', 'in:0,1,2'],
            'check_in'  => ['nullable', 'date_format:H:i'],
            'check_out' => ['nullable', 'date_format:H:i', 'required_with:check_in'],
            'remarks'   => ['nullable', 'string', 'max:255'],
        ]);

        $checkIn = $data['check_in'] ? $attendance->date->copy()->setTimeFromTimeString($data['check_in']) : null;
        $checkOut = $data['check_out'] ? $attendance->date->copy()->setTimeFromTimeString($data['check_out']) : null;

        if ($checkIn && $checkOut && $checkOut->lte($checkIn)) {
            return back()->withInput()->withErrors(['check_out' => __('Check-out must be after check-in.')]);
        }

        $attendance->update([
            'status'         => (int) $data['status'],
            'check_in'       => $checkIn,
            'check_out'      => $checkOut,
            'worked_minutes' => ($checkIn && $checkOut) ? $checkIn->diffInMinutes($checkOut) : 0,
            'remarks'        => $data['remarks'] ?? null,
            'source'         => 'manual',
        ]);

        flash(__('Attendance updated (manual override).'))->success();

        return redirect()->route('backend.attendances.show', $attendance->id);
    }

    /** Drop any manual override and rebuild the day from the raw punches. */
    public function recalculate(int $id, AttendanceCalculator $calculator): RedirectResponse
    {
        $attendance = StudentAttendance::findOrFail($id);

        $calculator->recompute($attendance->student_id, $attendance->date, force: true);

        flash(__('Attendance recalculated from punches.'))->success();

        return redirect()->route('backend.attendances.show', $attendance->id);
    }
}
