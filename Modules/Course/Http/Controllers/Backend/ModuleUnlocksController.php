<?php

namespace Modules\Course\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Modules\Center\Models\Center;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseEnrollment;
use Modules\Student\Models\Student;
use Modules\Course\Models\ModuleCompletion;
use Yajra\DataTables\DataTables;

/**
 * Admin backend: manually unlock course modules for an individual student.
 *
 * This is the admin-wide counterpart of the trainer portal's Module Unlocks
 * screen (Modules\Trainer\Http\Controllers\Portal\ModuleUnlocksController). The
 * admin sees every enrollment across all centers — there is no center scoping.
 * Unlocking a module writes a per-enrollment override that bypasses the
 * sequential lock for that one module (see CourseEnrollment::isModuleUnlocked).
 *
 * Access is gated at the route level (view_courses to view, edit_courses to
 * toggle), matching the rest of the Course backend, so this controller does not
 * use the Authorizable trait.
 */
class ModuleUnlocksController extends Controller
{
    /**
     * List every enrollment, newest first, with an optional search over the
     * student's name / enrollment number and the course title, plus exact
     * Student / Course / Center filters.
     */
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $studentId = $request->integer('student') ?: null;
        $courseId = $request->integer('course') ?: null;
        $centerId = $request->integer('center') ?: null;

        $enrollments = CourseEnrollment::query()
            ->with(['student:id,name,enrollment_number,center_id', 'student.center:id,name', 'course:id,title'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->whereHas('student', fn ($s) => $s
                            ->where('name', 'like', "%{$q}%")
                            ->orWhere('enrollment_number', 'like', "%{$q}%"))
                        ->orWhereHas('course', fn ($c) => $c->where('title', 'like', "%{$q}%"));
                });
            })
            ->when($studentId, fn ($query, $id) => $query->where('student_id', $id))
            ->when($courseId, fn ($query, $id) => $query->where('course_id', $id))
            ->when($centerId, fn ($query, $id) => $query->whereHas('student', fn ($s) => $s->where('center_id', $id)))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $students = Student::whereIn('id', CourseEnrollment::select('student_id'))
            ->orderBy('name')
            ->get(['id', 'name', 'enrollment_number']);
        $courses = Course::orderBy('title')->get(['id', 'title']);
        $centers = Center::orderBy('name')->get(['id', 'name']);

        logUserAccess('Module Unlocks List');

        return view('course::backend.module-unlocks.index', compact(
            'enrollments', 'q', 'students', 'courses', 'centers', 'studentId', 'courseId', 'centerId'
        ));
    }

    /**
     * Show one enrollment's header; the module list itself loads via the ajax
     * datatable at index_data().
     */
    public function show(int $enrollment): View
    {
        $enrollment = CourseEnrollment::with([
            'student:id,name,enrollment_number,center_id', 'student.center:id,name',
            'course:id,title',
        ])->findOrFail($enrollment);

        logUserAccess('Module Unlocks Show | Enrollment: '.$enrollment->id);

        return view('course::backend.module-unlocks.show', compact('enrollment'));
    }

    /**
     * Ajax datatable feed for the module list of one enrollment: each row's
     * unlock state (sequential rule + any manual override) plus, for admins
     * with edit_courses, a toggle switch to set the manual override.
     */
    public function index_data(int $enrollment): JsonResponse
    {
        $enrollment = CourseEnrollment::with('course.modules')->findOrFail($enrollment);

        $completions = $enrollment->moduleCompletions()->get()->keyBy('course_module_id');

        $modules = ($enrollment->course?->modules ?? collect())->map(function ($m) use ($enrollment, $completions) {
            $completion = $completions->get($m->id);
            $m->manually_unlocked = (bool) ($completion?->manually_unlocked);
            $m->is_completed       = (bool) ($completion?->completed_at);
            $m->unlocked = $enrollment->isModuleUnlocked($m);

            return $m;
        })->values();

        $canEdit = Auth::user()->can('edit_courses');

        return DataTables::of($modules)
            ->addColumn('title_label', function ($m) {
                $badges = '';
                if ($m->requires_trainer_approval) {
                    $badges .= ' <span class="badge bg-info-subtle text-info ms-1"><i class="ti ti-thumb-up"></i> '.__('course::text.approve').'</span>';
                }
                if ($m->is_completed) {
                    $badges .= ' <span class="badge bg-success-subtle text-success ms-1"><i class="ti ti-check"></i> '.__('course::text.completed').'</span>';
                }

                return '<span class="fw-semibold">'.e($m->title).'</span>'.$badges;
            })
            ->addColumn('unlocked_label', fn ($m) => $m->unlocked
                ? '<span class="badge bg-success-subtle text-success"><i class="ti ti-lock-open"></i> '.__('course::text.unlocked').'</span>'
                : '<span class="badge bg-secondary-subtle text-secondary"><i class="ti ti-lock"></i> '.__('course::text.locked').'</span>')
            ->addColumn('manual_unlock', function ($m) use ($canEdit) {
                if (! $canEdit) {
                    return $m->manually_unlocked
                        ? '<span class="badge bg-success-subtle text-success"><i class="ti ti-lock-open"></i> '.__('course::text.unlocked').'</span>'
                        : '<span class="text-muted">—</span>';
                }

                $checked = $m->manually_unlocked ? 'checked' : '';

                return '<div class="form-check form-switch d-inline-block m-0">'
                    .'<input class="form-check-input module-unlock-switch" type="checkbox" role="switch"'
                    .' data-module-id="'.$m->id.'" id="unlock_'.$m->id.'" '.$checked.'>'
                    .'<label class="form-check-label visually-hidden" for="unlock_'.$m->id.'">'
                    .__('course::text.manual_unlock').' — '.e($m->title).'</label>'
                    .'</div>';
            })
            ->rawColumns(['title_label', 'unlocked_label', 'manual_unlock'])
            ->make(true);
    }

    /**
     * Toggle the manual unlock for a single module of an enrollment. Called via
     * ajax from the switch in index_data()'s manual_unlock column, so it
     * responds with the row's fresh state rather than redirecting.
     */
    public function toggle(Request $request, int $enrollment): JsonResponse
    {
        $enrollment = CourseEnrollment::with('course.modules')->findOrFail($enrollment);

        $data = $request->validate([
            'course_module_id' => ['required', 'integer', 'exists:course_modules,id'],
            'unlock'           => ['required', 'in:0,1'],
        ]);

        // The module must belong to this enrollment's course.
        $module = ($enrollment->course?->modules ?? collect())
            ->firstWhere('id', (int) $data['course_module_id']);
        abort_unless($module, 404);

        $completion = ModuleCompletion::firstOrNew([
            'course_enrollment_id' => $enrollment->id,
            'course_module_id'     => (int) $data['course_module_id'],
        ]);

        if ($data['unlock'] === '1') {
            $completion->manually_unlocked = true;
            // unlocked_by is a trainers FK, so an admin-initiated unlock leaves it
            // null (matches EnrollmentsController::toggleModule).
            $completion->unlocked_by = null;
            $completion->unlocked_at = Carbon::now();
        } else {
            $completion->manually_unlocked = false;
            $completion->unlocked_by       = null;
            $completion->unlocked_at       = null;
        }

        $completion->save();

        logUserAccess('Module Unlocks Toggle | Enrollment: '.$enrollment->id.' Module: '.$module->id);

        return response()->json([
            'message'           => __('course::text.module_unlock_saved'),
            'manually_unlocked' => (bool) $completion->manually_unlocked,
            'unlocked'          => $enrollment->isModuleUnlocked($module),
        ]);
    }
}
