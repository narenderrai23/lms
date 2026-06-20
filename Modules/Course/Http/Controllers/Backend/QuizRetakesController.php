<?php

namespace Modules\Course\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Modules\Course\Models\Course;
use Modules\Course\Models\ModuleQuiz;
use Modules\Course\Models\QuizRetakeGrant;
use Modules\Course\Services\RetakePolicy;

/**
 * Admin: grant / revoke Assessment Test retakes for enrolled students.
 */
class QuizRetakesController extends Controller
{
    public function store(Request $request, Course $course): RedirectResponse
    {
        $data = $request->validate([
            'module_quiz_id' => [
                'required',
                Rule::exists('module_quizzes', 'id')->where('course_id', $course->id),
            ],
            'student_id' => [
                'required',
                Rule::exists('course_enrollments', 'student_id')->where('course_id', $course->id),
            ],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $admin = Auth::user();

        RetakePolicy::grant(
            (int) $data['module_quiz_id'],
            (int) $data['student_id'],
            'admin',
            $admin?->id,
            $admin?->name,
            $data['note'] ?? null,
        );

        flash(__('course::text.retake_granted'))->success()->important();

        return redirect()->route('backend.courses.show', $course->id);
    }

    public function destroy(QuizRetakeGrant $grant): RedirectResponse
    {
        $courseId = $grant->quiz?->course_id;

        // Only an unconsumed grant can be revoked.
        abort_if($grant->isConsumed(), 422, 'This retake has already been used.');

        $grant->delete();

        flash(__('course::text.retake_revoked'))->success()->important();

        return $courseId
            ? redirect()->route('backend.courses.show', $courseId)
            : back();
    }
}
