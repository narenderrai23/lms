<?php

namespace Modules\Attendance\Http\Controllers\Trainer;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Attendance\Models\StudentAttendance;
use Modules\Attendance\Services\MonthlyAttendance;
use Modules\Student\Models\Student;
use Modules\Trainer\Http\Controllers\Portal\Concerns\ScopesToTrainer;

/**
 * Trainer portal: the daily biometric attendance of the students at this
 * trainer's centers — the same machine data the admin screen shows, scoped to
 * the roster the trainer is responsible for.
 *
 * Read-only. Attendance is computed from the machine punches; a trainer marks
 * per-class attendance elsewhere (Modules\Course\Models\ClassAttendance).
 */
class StudentAttendanceController extends Controller
{
    use ScopesToTrainer;

    public function index(Request $request): View
    {
        $centerIds = $this->centerIds();

        $from = $request->filled('from') ? Carbon::parse($request->input('from')) : now()->startOfMonth();
        $to   = $request->filled('to') ? Carbon::parse($request->input('to')) : now();

        // A center outside the trainer's own list is ignored rather than obeyed.
        $filterCenter = (int) $request->query('center');
        if ($filterCenter && ! in_array($filterCenter, $centerIds, true)) {
            $filterCenter = 0;
        }

        $query = StudentAttendance::with('student:id,name,enrollment_number,biometric_id,center_id')
            ->whereHas('student', fn ($s) => $s->whereIn('center_id', $centerIds))
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->when($filterCenter, fn ($q) => $q->whereHas(
                'student',
                fn ($s) => $s->where('center_id', $filterCenter)
            ))
            ->when($request->filled('student'), function ($q) use ($request) {
                $term = trim($request->input('student'));
                $q->whereHas('student', fn ($s) => $s
                    ->where('name', 'LIKE', "%{$term}%")
                    ->orWhere('enrollment_number', 'LIKE', "%{$term}%")
                    ->orWhere('biometric_id', 'LIKE', "%{$term}%"));
            })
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

        $centers = $this->trainer()->centers()->orderBy('name')->get(['centers.id', 'name']);

        return view('attendance::trainer.index', compact(
            'attendances', 'centers', 'summary', 'from', 'to', 'filterCenter'
        ));
    }

    /** One student's month, as the calendar the student sees in their own portal. */
    public function show(Request $request, int $student, MonthlyAttendance $month): View
    {
        $record = Student::whereIn('center_id', $this->centerIds())
            ->findOrFail($student);

        return view('attendance::trainer.calendar', $month->for(
            $record->id,
            (string) $request->query('month', ''),
        ) + ['student' => $record]);
    }
}
