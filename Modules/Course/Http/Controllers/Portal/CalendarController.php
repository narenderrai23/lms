<?php

namespace Modules\Course\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Modules\Course\Models\CourseEnrollment;

/**
 * Student portal calendar (student.portal.calendar).
 *
 * A month view of the dated deadlines in a learner's schedule: the day access to
 * each active course expires. Lessons carry no date of their own — availability
 * is decided by the sequential module unlock, not a calendar — so they are not
 * plotted. The list version of the same deadlines already lives on the
 * dashboard; this lays them on a grid.
 */
class CalendarController extends Controller
{
    public function index(Request $request): View
    {
        $student = Auth::guard('student')->user();

        // Anchor month from ?month=YYYY-MM (default: current month).
        $monthStart = $this->parseMonth((string) $request->query('month', ''));
        $monthEnd = $monthStart->copy()->endOfMonth();

        $events = CourseEnrollment::with('course')
            ->where('student_id', $student->id)
            ->active()
            ->get()
            ->filter(fn (CourseEnrollment $e) => $e->course && $e->expires_at)
            ->map(fn (CourseEnrollment $e) => [
                'date' => $e->expires_at->copy()->startOfDay(),
                'title' => $e->course->title,
                'url' => route('student.portal.courses.show', $e->course->id),
            ])
            ->values();

        // Group by Y-m-d for O(1) cell lookup.
        $byDate = $events->groupBy(fn ($e) => $e['date']->toDateString());

        // Month grid: whole weeks (Sunday-start) covering the month.
        $gridStart = $monthStart->copy()->startOfWeek(Carbon::SUNDAY);
        $gridEnd = $monthEnd->copy()->endOfWeek(Carbon::SATURDAY);

        $weeks = [];
        $week = [];
        for ($day = $gridStart->copy(); $day->lte($gridEnd); $day->addDay()) {
            $week[] = [
                'date' => $day->copy(),
                'inMonth' => $day->isSameMonth($monthStart),
                'isToday' => $day->isToday(),
                'events' => ($byDate->get($day->toDateString()) ?? collect())->values(),
            ];
            if (count($week) === 7) {
                $weeks[] = $week;
                $week = [];
            }
        }

        // Agenda (mobile): this month's events, chronological.
        $agenda = $events
            ->filter(fn ($e) => $e['date']->between($monthStart, $monthEnd))
            ->sortBy(fn ($e) => $e['date']->timestamp)
            ->values();

        return view('course::portal.calendar', [
            'monthLabel' => $monthStart->format('F Y'),
            'prevMonth' => $monthStart->copy()->subMonthNoOverflow()->format('Y-m'),
            'nextMonth' => $monthStart->copy()->addMonthNoOverflow()->format('Y-m'),
            'isCurrentMonth' => $monthStart->isSameMonth(now()),
            'weeks' => $weeks,
            'agenda' => $agenda,
        ]);
    }

    /** Parse ?month=YYYY-MM into a start-of-month Carbon, else current month. */
    private function parseMonth(string $value): Carbon
    {
        if (preg_match('/^\d{4}-\d{2}$/', $value)) {
            try {
                return Carbon::createFromFormat('Y-m-d', $value.'-01')->startOfMonth();
            } catch (\Throwable $e) {
                // fall through to default
            }
        }

        return now()->startOfMonth();
    }
}
