<?php

namespace Modules\Course\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Modules\Course\Models\CourseEnrollment;
use Modules\Course\Models\ModuleCompletion;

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
     * student's name / enrollment number and the course title.
     */
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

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
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        logUserAccess('Module Unlocks List');

        return view('course::backend.module-unlocks.index', compact('enrollments', 'q'));
    }

    /**
     * Show one enrollment's modules with their current unlock state.
     */
    public function show(int $enrollment): View
    {
        $enrollment = CourseEnrollment::with([
            'student:id,name,enrollment_number,center_id', 'student.center:id,name',
            'course:id,title', 'course.modules',
        ])->findOrFail($enrollment);

        $completions = $enrollment->moduleCompletions()->get()->keyBy('course_module_id');

        $modules = ($enrollment->course?->modules ?? collect())->map(function ($m) use ($enrollment, $completions) {
            $completion = $completions->get($m->id);
            $m->manually_unlocked = (bool) ($completion?->manually_unlocked);
            $m->is_completed       = (bool) ($completion?->completed_at);
            // Effective access state (sequential rule + any manual override).
            $m->unlocked = $enrollment->isModuleUnlocked($m);

            return $m;
        });

        logUserAccess('Module Unlocks Show | Enrollment: '.$enrollment->id);

        return view('course::backend.module-unlocks.show', compact('enrollment', 'modules'));
    }

    /**
     * Toggle the manual unlock for a single module of an enrollment.
     */
    public function toggle(Request $request, int $enrollment): RedirectResponse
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

        flash(__('course::text.module_unlock_saved'))->success();

        logUserAccess('Module Unlocks Toggle | Enrollment: '.$enrollment->id.' Module: '.$module->id);

        return back();
    }
}
