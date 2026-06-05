<?php

namespace Modules\Course\Http\Controllers\Backend;

use App\Authorizable;
use App\Http\Controllers\Backend\BackendBaseController;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseEnrollment;
use Modules\Course\Models\ModuleCompletion;
use Modules\Student\Models\Student;
use Yajra\DataTables\DataTables;

/**
 * Admin management of course enrollments — the link between students and
 * courses. The course_enrollments table is the source of truth; this controller
 * provides full CRUD plus convenience endpoints used by the inline panels on the
 * Course and Student "show" pages, and per-module progress controls.
 */
class EnrollmentsController extends BackendBaseController
{
    use Authorizable;

    public function __construct()
    {
        $this->module_title = 'Enrollments';
        $this->module_name = 'enrollments';
        $this->module_path = 'course::backend';
        $this->module_icon = 'ti ti-user-plus';
        $this->module_model = CourseEnrollment::class;
    }

    /**
     * Server-side datatable feed for the enrollment list.
     */
    public function index_data(): JsonResponse
    {
        $data = CourseEnrollment::query()
            ->with([
                'student:id,name,enrollment_number',
                'course:id,title',
                'course.modules:id,course_id,requires_trainer_approval',
                'moduleCompletions',
            ])
            ->select('course_enrollments.*');

        return DataTables::of($data)
            ->addColumn('student', fn ($r) => $r->student
                ? '<strong>'.e($r->student->name).'</strong>'
                    .($r->student->enrollment_number ? '<br><small class="text-muted">'.e($r->student->enrollment_number).'</small>' : '')
                : '—')
            ->addColumn('course', fn ($r) => $r->course ? e($r->course->title) : '—')
            ->addColumn('progress', function ($r) {
                $pct = $r->progressPercent();

                return '<div class="progress" style="height:16px;min-width:90px;">'
                    .'<div class="progress-bar" role="progressbar" style="width:'.$pct.'%;" '
                    .'aria-valuenow="'.$pct.'" aria-valuemin="0" aria-valuemax="100">'.$pct.'%</div></div>';
            })
            ->addColumn('status_label', fn ($r) => $r->status_label)
            ->editColumn('started_at', fn ($r) => $r->started_at?->isoFormat('ll') ?? '—')
            ->editColumn('expires_at', function ($r) {
                if (! $r->expires_at) {
                    return '<span class="text-muted">—</span>';
                }

                return $r->is_expired
                    ? '<span class="text-danger">'.$r->expires_at->isoFormat('ll').'</span>'
                    : $r->expires_at->isoFormat('ll');
            })
            ->addColumn('action', function ($r) {
                $module_name = $this->module_name;

                return view('backend.includes.action_column', compact('module_name'))->with('data', $r);
            })
            ->rawColumns(['student', 'progress', 'status_label', 'expires_at', 'action'])
            ->orderColumn('student', 'student_id $1')
            ->make(true);
    }

    /**
     * Show the create form. Pre-selects a course or student when the request
     * carries ?course_id= or ?student_id= (used by the inline "enroll" panels).
     */
    public function create(): View
    {
        extract($this->moduleContext());

        $module_action = 'Create';

        $students = Student::orderBy('name')->get(['id', 'name', 'enrollment_number']);
        $courses = Course::orderBy('title')->get(['id', 'title']);
        $statuses = CourseEnrollment::statuses();

        $selectedStudent = request()->integer('student_id') ?: null;
        $selectedCourse = request()->integer('course_id') ?: null;

        logUserAccess($module_title.' '.$module_action);

        return view("{$module_path}.{$module_name}.create", compact(
            'module_title', 'module_name', 'module_path', 'module_icon', 'module_name_singular',
            'module_action', 'students', 'courses', 'statuses', 'selectedStudent', 'selectedCourse'
        ));
    }

    /**
     * Persist a new enrollment. The (student_id, course_id) pair is unique, so a
     * duplicate is reported as a validation error rather than a DB exception.
     */
    public function store(Request $request): RedirectResponse
    {
        extract($this->moduleContext());

        $module_action = 'Store';

        $data = $this->validateEnrollment($request);

        $enrollment = DB::transaction(fn () => CourseEnrollment::create($data));

        flash("New '".Str::singular($module_title)."' Added")->success()->important();

        logUserAccess($module_title.' '.$module_action.' | Id: '.$enrollment->id);

        return $this->redirectAfterWrite($request, $enrollment);
    }

    /**
     * Show one enrollment with full per-module progress detail.
     */
    public function show($id): View
    {
        extract($this->moduleContext());

        $module_action = 'Show';

        $enrollment = CourseEnrollment::with([
            'student',
            'course.modules.contents',
            'moduleCompletions',
            'contentViews',
        ])->findOrFail($id);

        logUserAccess($module_title.' '.$module_action.' | Id: '.$enrollment->id);

        return view("{$module_path}.{$module_name}.show", compact(
            'module_title', 'module_name', 'module_path', 'module_icon',
            'module_name_singular', 'module_action', 'enrollment'
        ));
    }

    /**
     * Show the edit form. Student/course are not changeable here (recreate the
     * enrollment instead) — only the dates and status are editable.
     */
    public function edit($id): View
    {
        extract($this->moduleContext());

        $module_action = 'Edit';

        $enrollment = CourseEnrollment::with(['student:id,name', 'course:id,title'])->findOrFail($id);
        $statuses = CourseEnrollment::statuses();

        logUserAccess($module_title.' '.$module_action.' | Id: '.$enrollment->id);

        return view("{$module_path}.{$module_name}.edit", compact(
            'module_title', 'module_name', 'module_path', 'module_icon',
            'module_name_singular', 'module_action', 'enrollment', 'statuses'
        ));
    }

    /**
     * Update an enrollment's dates and status (student/course are immutable).
     */
    public function update(Request $request, $id): RedirectResponse
    {
        extract($this->moduleContext());

        $module_action = 'Update';

        $enrollment = CourseEnrollment::findOrFail($id);

        $data = $request->validate([
            'started_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:started_at'],
            'status' => ['required', 'integer', 'in:0,1,2,3'],
        ]);

        DB::transaction(fn () => $enrollment->update($data));

        flash(Str::singular($module_title).' Updated Successfully')->success()->important();

        logUserAccess($module_title.' '.$module_action.' | Id: '.$enrollment->id);

        return redirect()->route("backend.{$module_name}.show", $enrollment->id);
    }

    /**
     * Delete an enrollment (cascades to its completions and views).
     */
    public function destroy($id): RedirectResponse
    {
        extract($this->moduleContext());

        $module_action = 'Destroy';

        $enrollment = CourseEnrollment::findOrFail($id);
        $enrollment->delete();

        flash(Str::singular($module_title).' Deleted Successfully!')->success()->important();

        logUserAccess($module_title.' '.$module_action.' | Id: '.$id);

        return $this->redirectAfterWrite(request(), $enrollment, deleted: true);
    }

    /**
     * Toggle a module's completion/approval for this enrollment. Used by the
     * progress panel on the enrollment show page to manually grant progress.
     */
    public function toggleModule(Request $request, $id): RedirectResponse
    {
        $enrollment = CourseEnrollment::findOrFail($id);

        $request->validate([
            'course_module_id' => ['required', 'integer', 'exists:course_modules,id'],
            'action' => ['required', 'in:complete,reset,approve,unapprove'],
        ]);

        $moduleId = $request->integer('course_module_id');

        $completion = ModuleCompletion::firstOrNew([
            'course_enrollment_id' => $enrollment->id,
            'course_module_id' => $moduleId,
        ]);

        switch ($request->input('action')) {
            case 'complete':
                $completion->completed_at = Carbon::now();
                break;
            case 'reset':
                $completion->completed_at = null;
                $completion->trainer_approved = false;
                break;
            case 'approve':
                $completion->trainer_approved = true;
                $completion->completed_at = $completion->completed_at ?? Carbon::now();
                break;
            case 'unapprove':
                $completion->trainer_approved = false;
                break;
        }

        $completion->save();

        flash('Module progress updated.')->success();

        logUserAccess($this->module_title.' ToggleModule | Enrollment: '.$enrollment->id.' Module: '.$moduleId);

        return redirect()->route("backend.{$this->module_name}.show", $enrollment->id);
    }

    /**
     * Shared validation for store. Includes a composite-uniqueness check so a
     * student cannot be enrolled in the same course twice.
     *
     * @return array<string, mixed>
     */
    private function validateEnrollment(Request $request): array
    {
        $request->validate([
            'student_id' => [
                'required', 'integer', 'exists:students,id',
                Rule::unique('course_enrollments')->where(
                    fn ($q) => $q->where('course_id', $request->input('course_id'))
                ),
            ],
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'started_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:started_at'],
            'status' => ['required', 'integer', 'in:0,1,2,3'],
        ], [
            'student_id.unique' => __('This student is already enrolled in the selected course.'),
        ]);

        return $request->only(['student_id', 'course_id', 'started_at', 'expires_at', 'status']);
    }

    /**
     * After a create/delete, return to the originating page when the request
     * carried a redirect hint (the inline panels send ?redirect=course|student),
     * otherwise fall back to the enrollment index.
     */
    private function redirectAfterWrite(Request $request, CourseEnrollment $enrollment, bool $deleted = false): RedirectResponse
    {
        return match ($request->input('redirect')) {
            'course' => redirect()->route('backend.courses.show', $enrollment->course_id),
            'student' => redirect()->route('backend.students.show', $enrollment->student_id),
            default => $deleted
                ? redirect("admin/{$this->module_name}")
                : redirect()->route("backend.{$this->module_name}.show", $enrollment->id),
        };
    }
}
