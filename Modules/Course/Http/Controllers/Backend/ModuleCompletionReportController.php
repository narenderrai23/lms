<?php

namespace Modules\Course\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Center\Models\Center;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseEnrollment;
use Modules\Course\Models\CourseModule;
use Modules\Course\Exports\SheetExport;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Admin backend: Module Completion Report.
 *
 * The sign-off view of progress — which modules staff have actually marked
 * complete for each student — as opposed to the Course Completion Report, which
 * shows what students have watched. This is CourseEnrollment::progressPercent(),
 * the figure certificate eligibility is decided on, and until now it was only
 * visible one enrollment at a time on admin/enrollments/{id}.
 *
 * Pick a course and the report becomes a student × module matrix, one column per
 * module. With no course picked (modules differ per course, so there is no
 * shared column set) it falls back to a summary: modules complete out of total.
 *
 * Read-only and gated at the route level (view_courses). Module completions are
 * changed from the enrollment page, which every row links to.
 */
class ModuleCompletionReportController extends Controller
{
    /** Per-module completion state, matrixed when a single course is selected. */
    public function index(Request $request): View
    {
        $filters = $this->filters($request);

        $enrollments = $this->query($filters)
            ->latest('course_enrollments.id')
            ->paginate(25)
            ->withQueryString();

        // The matrix only has meaningful columns when every row shares a course.
        $modules = $filters['course']
            ? CourseModule::where('course_id', $filters['course'])
                ->orderBy('position')
                ->get(['id', 'position', 'title', 'requires_trainer_approval'])
            : collect();

        $enrollments->getCollection()->transform(fn (CourseEnrollment $e) => $this->decorate($e, $modules));

        // Completion state is counted from the decorated rows, not stored, so it
        // narrows the page after the fact rather than in SQL.
        if ($filters['state'] !== null) {
            $enrollments->setCollection(
                $enrollments->getCollection()
                    ->filter(fn (CourseEnrollment $e) => $this->stateOf($e) === $filters['state'])
                    ->values()
            );
        }

        logUserAccess('Module Completion Report');

        return view('course::backend.reports.module-completion', [
            'enrollments' => $enrollments,
            'modules' => $modules,
            'filters' => $filters,
            'courses' => Course::orderBy('title')->get(['id', 'title']),
            'centers' => Center::orderBy('name')->get(['id', 'name']),
            'statuses' => CourseEnrollment::statuses(),
        ]);
    }

    /**
     * Streaming Excel export of the full (unpaginated) filtered result set.
     *
     * The matrix columns only exist when one course is selected, so the sheet
     * carries the summary figures plus, when a course is picked, one column per
     * module holding that module's state.
     */
    public function export(Request $request): BinaryFileResponse
    {
        $filters = $this->filters($request);

        $modules = $filters['course']
            ? CourseModule::where('course_id', $filters['course'])
                ->orderBy('position')
                ->get(['id', 'position', 'title', 'requires_trainer_approval'])
            : collect();

        $headings = array_merge(
            ['Student', 'Enrollment No', 'Center', 'Course', 'Modules Complete', 'Modules Total', 'Progress %', 'Status'],
            $modules->map(fn ($m) => $m->position.'. '.$m->title)->all(),
        );

        $labels = ['complete' => 'Complete', 'awaiting' => 'Awaiting approval', 'none' => '—'];

        $rows = new Collection;

        $this->query($filters)->orderBy('course_enrollments.id')->chunk(300, function ($chunk) use ($rows, $modules, $filters, $labels) {
            foreach ($chunk as $enrollment) {
                $e = $this->decorate($enrollment, $modules);

                if ($filters['state'] !== null && $this->stateOf($e) !== $filters['state']) {
                    continue;
                }

                $row = [
                    $e->student?->name ?? '—',
                    $e->student?->enrollment_number ?? '',
                    $e->student?->center?->name ?? '',
                    $e->course?->title ?? '—',
                    $e->modules_complete,
                    $e->modules_total,
                    $e->module_percent,
                    CourseEnrollment::statuses()[$e->status] ?? 'Unknown',
                ];

                foreach ($modules as $module) {
                    $row[] = $labels[$e->module_states[$module->id] ?? 'none'];
                }

                $rows->push($row);
            }
        });

        return Excel::download(new SheetExport($headings, $rows), 'module-completion-report.xlsx');
    }

    /**
     * Normalize the request into a filter bag.
     *
     * @return array{q:string, course:?int, center:?int, status:?int, state:?string}
     */
    private function filters(Request $request): array
    {
        $state = (string) $request->query('state', '');

        return [
            'q' => trim((string) $request->query('q', '')),
            'course' => ($c = $request->query('course')) !== null && $c !== '' ? (int) $c : null,
            'center' => ($c = $request->query('center')) !== null && $c !== '' ? (int) $c : null,
            'status' => ($s = $request->query('status')) !== null && $s !== '' ? (int) $s : null,
            'state' => in_array($state, ['none', 'partial', 'complete'], true) ? $state : null,
        ];
    }

    /**
     * Base query with the eager loads progressPercent() needs, so the whole page
     * is resolved without per-row queries.
     *
     * @param  array{q:string, course:?int, center:?int, status:?int, state:?string}  $filters
     */
    private function query(array $filters): Builder
    {
        return CourseEnrollment::query()
            ->with([
                'student:id,name,enrollment_number,center_id',
                'student.center:id,name',
                'course:id,title',
                'course.modules:id,course_id,position,title,requires_trainer_approval',
                'moduleCompletions',
            ])
            ->when($filters['course'], fn ($q, $id) => $q->where('course_id', $id))
            ->when($filters['status'] !== null, fn ($q) => $q->where('status', $filters['status']))
            ->when($filters['center'], fn ($q, $id) => $q->whereHas('student', fn ($s) => $s->where('center_id', $id)))
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $term = $filters['q'];
                $q->where(function ($sub) use ($term) {
                    $sub->whereHas('student', fn ($s) => $s
                        ->where('name', 'like', "%{$term}%")
                        ->orWhere('enrollment_number', 'like', "%{$term}%"))
                        ->orWhereHas('course', fn ($c) => $c->where('title', 'like', "%{$term}%"));
                });
            });
    }

    /**
     * Where an enrollment sits overall: none (nothing signed off), complete
     * (every module signed off) or partial. Modules still awaiting trainer
     * approval do not count as complete, matching progressPercent().
     *
     * An enrollment whose course has no modules reports 'none' — there is
     * nothing to complete, and calling that "complete" would flatter the report.
     */
    private function stateOf(CourseEnrollment $e): string
    {
        if ($e->modules_total === 0 || $e->modules_complete === 0) {
            return 'none';
        }

        return $e->modules_complete === $e->modules_total ? 'complete' : 'partial';
    }

    /**
     * Attach the per-module states and the summary counts the view renders.
     *
     * Each module resolves to one of: complete (signed off, and approved when the
     * module demands it), awaiting (completed but still needing trainer approval),
     * or none. The same three states the enrollment page shows, in bulk.
     *
     * @param  \Illuminate\Support\Collection<int, CourseModule>  $matrixModules
     */
    private function decorate(CourseEnrollment $e, $matrixModules): CourseEnrollment
    {
        $completions = $e->moduleCompletions->keyBy('course_module_id');

        // Matrix columns when a course is selected; otherwise the enrollment's
        // own modules, which is all the summary counts need.
        $modules = $matrixModules->isNotEmpty()
            ? $matrixModules
            : ($e->course?->modules ?? collect());

        $states = [];
        foreach ($modules as $module) {
            $completion = $completions->get($module->id);

            if (! $completion || ! $completion->completed_at) {
                $states[$module->id] = 'none';

                continue;
            }

            $states[$module->id] = ($module->requires_trainer_approval && ! $completion->trainer_approved)
                ? 'awaiting'
                : 'complete';
        }

        $e->module_states = $states;
        $e->modules_total = count($states);
        $e->modules_complete = count(array_filter($states, fn ($s) => $s === 'complete'));
        $e->modules_awaiting = count(array_filter($states, fn ($s) => $s === 'awaiting'));
        $e->module_percent = $e->progressPercent();

        return $e;
    }
}
