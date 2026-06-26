<?php

namespace Modules\Course\Http\Controllers\Backend;

use App\Authorizable;
use App\Http\Controllers\Backend\BackendBaseController;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Course\Http\Requests\StoreEnrollmentRequest;
use Modules\Course\Http\Requests\ToggleModuleRequest;
use Modules\Course\Http\Requests\UpdateEnrollmentRequest;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseEnrollment;
use Modules\Course\Models\ModuleCompletion;
use Modules\Student\Models\Student;

/**
 * Admin management of course enrollments — the link between students and
 * courses. The course_enrollments table is the source of truth; this controller
 * provides per-enrollment CRUD plus the inline panels on the Course and Student
 * "show" pages, and per-module progress controls. There is no standalone
 * enrollment listing — enrollments are managed from within the Student section.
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

        // Validation (incl. the composite student/course uniqueness) lives in the
        // FormRequest. The base store() is typed store(Request $request), so we
        // resolve from the container rather than method-inject.
        $data = app(StoreEnrollmentRequest::class)
            ->only(['student_id', 'course_id', 'started_at', 'expires_at', 'status']);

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

        // Resolved from the container (base update() is typed update(Request, $id)).
        $data = app(UpdateEnrollmentRequest::class)->validated();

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
    public function toggleModule(ToggleModuleRequest $request, $id): RedirectResponse
    {
        $enrollment = CourseEnrollment::findOrFail($id);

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
            case 'unlock':
                // Manual per-student unlock — bypasses the sequential lock for
                // this one module. unlocked_by is a trainers FK, so it stays
                // null for an admin-initiated unlock.
                $completion->manually_unlocked = true;
                $completion->unlocked_by = null;
                $completion->unlocked_at = Carbon::now();
                break;
            case 'lock':
                $completion->manually_unlocked = false;
                $completion->unlocked_by = null;
                $completion->unlocked_at = null;
                break;
        }

        $completion->save();

        flash('Module progress updated.')->success();

        logUserAccess($this->module_title.' ToggleModule | Enrollment: '.$enrollment->id.' Module: '.$moduleId);

        return redirect()->route("backend.{$this->module_name}.show", $enrollment->id);
    }

    /**
     * After a create/delete, return to the originating page when the request
     * carried a redirect hint (the inline panels send ?redirect=course|student).
     * With no hint, a delete falls back to the Student section (enrollments have
     * no standalone listing); a create lands on the new enrollment's show page.
     */
    private function redirectAfterWrite(Request $request, CourseEnrollment $enrollment, bool $deleted = false): RedirectResponse
    {
        return match ($request->input('redirect')) {
            'course' => redirect()->route('backend.courses.show', $enrollment->course_id),
            'student' => redirect()->route('backend.students.show', $enrollment->student_id),
            'students' => redirect()->route('backend.students.index'),
            default => $deleted
                ? redirect()->route('backend.students.index')
                : redirect()->route("backend.{$this->module_name}.show", $enrollment->id),
        };
    }
}
