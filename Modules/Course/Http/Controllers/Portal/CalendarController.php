<?php

namespace Modules\Course\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Modules\Course\Models\CourseContent;
use Modules\Course\Models\CourseEnrollment;

/**
 * Student portal calendar (student.portal.calendar).
 *
 * A month view of the two dated things in a learner's schedule: when each
 * lesson becomes available (drip release_day off the enrollment start, or an
 * absolute release_at) and when course access expires. The list version of the
 * same deadlines already lives on the dashboard; this lays them on a grid.
 */
class CalendarController extends Controller
{
    public function index(Request $request): View
    {
        $student = Auth::guard('student')->user();

        // Anchor month from ?month=YYYY-MM (default: current month).
        $monthStart = $this->parseMonth((string) $request->query('month', ''));
        $monthEnd   = $monthStart->copy()->endOfMonth();

        $enrollments = CourseEnrollment::with(['course.modules.contents'])
            ->where('student_id', $student->id)
            ->active()
            ->get();

        // Build every dated event (lesson release + access expiry) for the student.
        $events = collect();
        foreach ($enrollments as $enrollment) {
            $course = $enrollment->course;
            if (! $course) {
                continue;
            }

            if ($enrollment->expires_at) {
                $events->push([
                    'date'   => $enrollment->expires_at->copy()->startOfDay(),
                    'type'   => 'expiry',
                    'title'  => $course->title,
                    'course' => $course->title,
                    'module' => null,
                    'url'    => route('student.portal.courses.show', $course->id),
                    'past'   => $enrollment->expires_at->isPast(),
                ]);
            }

            foreach ($course->modules as $module) {
                $unlocked = $enrollment->isModuleUnlocked($module);

                foreach ($module->contents as $content) {
                    if (in_array($content->type, ['reel', 'faq'], true)) {
                        continue;
                    }

                    $date = $this->releaseDate($content, $enrollment);
                    if (! $date) {
                        continue;
                    }

                    // Provide the module so the module_title accessor resolves
                    // without a lazy load ("Module 1: Trainer Video").
                    $content->setRelation('module', $module);

                    $events->push([
                        'date'   => $date->copy()->startOfDay(),
                        'type'   => 'release',
                        'title'  => $content->module_title,
                        'course' => $course->title,
                        'module' => $module->title,
                        'url'    => ($unlocked && $content->isReleasedFor($enrollment))
                            ? route('student.portal.courses.content', [$course->id, $module->id, $content->id])
                            : null,
                        'past'   => $date->isPast() || $date->isToday(),
                    ]);
                }
            }
        }

        // Group by Y-m-d for O(1) cell lookup.
        $byDate = $events->groupBy(fn ($e) => $e['date']->toDateString());

        // Month grid: whole weeks (Sunday-start) covering the month.
        $gridStart = $monthStart->copy()->startOfWeek(Carbon::SUNDAY);
        $gridEnd   = $monthEnd->copy()->endOfWeek(Carbon::SATURDAY);

        $weeks = [];
        $week  = [];
        for ($day = $gridStart->copy(); $day->lte($gridEnd); $day->addDay()) {
            $week[] = [
                'date'    => $day->copy(),
                'inMonth' => $day->isSameMonth($monthStart),
                'isToday' => $day->isToday(),
                'events'  => ($byDate->get($day->toDateString()) ?? collect())->values(),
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
            'monthLabel'     => $monthStart->format('F Y'),
            'prevMonth'      => $monthStart->copy()->subMonthNoOverflow()->format('Y-m'),
            'nextMonth'      => $monthStart->copy()->addMonthNoOverflow()->format('Y-m'),
            'isCurrentMonth' => $monthStart->isSameMonth(now()),
            'weeks'          => $weeks,
            'agenda'         => $agenda,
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

    /**
     * The calendar date a content becomes available for this enrollment:
     * an absolute release_at if set, otherwise the drip date
     * (enrollment start + release_day − 1 days). Null when undatable.
     */
    private function releaseDate(CourseContent $content, CourseEnrollment $enrollment): ?Carbon
    {
        if ($content->release_at) {
            return $content->release_at->copy();
        }

        $anchor = $enrollment->started_at ?? $enrollment->created_at;
        if (! $anchor) {
            return null;
        }

        $day = max(1, (int) ($content->release_day ?? 1));

        return $anchor->copy()->addDays($day - 1);
    }
}
