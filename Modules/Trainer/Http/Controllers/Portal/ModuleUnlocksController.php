<?php

namespace Modules\Trainer\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Modules\Course\Models\CourseEnrollment;
use Modules\Course\Models\ModuleCompletion;

/**
 * Trainer portal: manually unlock course modules for an individual student.
 *
 * Scope — a trainer may only manage students that belong to the trainer's own
 * center. Unlocking a module sets a per-enrollment override that bypasses the
 * sequential lock for that one module (see CourseEnrollment::isModuleUnlocked).
 */
class ModuleUnlocksController extends Controller
{
    /**
     * List the enrollments of students in the trainer's center.
     */
    public function index(): View
    {
        $trainer    = Auth::guard('trainer')->user();
        $centerIds  = $trainer->centers()->pluck('centers.id')->all();

        $enrollments = CourseEnrollment::with(['student:id,name,enrollment_number,center_id', 'course:id,title'])
            ->whereHas('student', fn ($q) => $q->whereIn('center_id', $centerIds))
            ->latest('id')
            ->get();

        return view('trainer::portal.module-unlocks.index', compact('enrollments'));
    }

    /**
     * Show one enrollment's modules with their current unlock state.
     */
    public function show(int $enrollment): View
    {
        $trainer    = Auth::guard('trainer')->user();
        $enrollment = $this->resolveEnrollment($enrollment, $trainer);

        $completions = $enrollment->moduleCompletions()->get()->keyBy('course_module_id');

        $modules = ($enrollment->course?->modules ?? collect())->map(function ($m) use ($enrollment, $completions) {
            $completion = $completions->get($m->id);
            $m->manually_unlocked = (bool) ($completion?->manually_unlocked);
            $m->is_completed       = (bool) ($completion?->completed_at);
            // Effective access state (sequential rule + any manual override).
            $m->unlocked = $enrollment->isModuleUnlocked($m);

            return $m;
        });

        return view('trainer::portal.module-unlocks.show', compact('enrollment', 'modules'));
    }

    /**
     * Toggle the manual unlock for a single module of an enrollment.
     */
    public function toggle(Request $request, int $enrollment): RedirectResponse
    {
        $trainer    = Auth::guard('trainer')->user();
        $enrollment = $this->resolveEnrollment($enrollment, $trainer);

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
            $completion->unlocked_by       = $trainer->id;
            $completion->unlocked_at       = Carbon::now();
        } else {
            $completion->manually_unlocked = false;
            $completion->unlocked_by       = null;
            $completion->unlocked_at       = null;
        }

        $completion->save();

        flash(__('course::text.module_unlock_saved'))->success();

        return back();
    }

    /**
     * Load an enrollment and ensure its student is in the trainer's center.
     */
    private function resolveEnrollment(int $id, $trainer): CourseEnrollment
    {
        $enrollment = CourseEnrollment::with(['student:id,name,enrollment_number,center_id', 'course.modules'])
            ->findOrFail($id);

        $centerIds = $trainer ? $trainer->centers()->pluck('centers.id')->all() : [];

        abort_unless(
            $trainer && in_array((int) $enrollment->student?->center_id, array_map('intval', $centerIds), true),
            403
        );

        return $enrollment;
    }
}
