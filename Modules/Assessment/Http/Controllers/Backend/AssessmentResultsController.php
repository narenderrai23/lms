<?php

namespace Modules\Assessment\Http\Controllers\Backend;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Modules\Assessment\Models\ModuleAssessment;
use Modules\Assessment\Models\AssessmentAttempt;

/**
 * Admin read-only view of every student's Assessment Test results
 * (completed attempts across all quizzes), with a per-attempt review.
 */
class AssessmentResultsController extends Controller
{
    /**
     * All completed attempts, newest first, with optional quiz / status filters.
     */
    public function index(Request $request): View
    {
        $filters = [
            'quiz'   => $request->integer('quiz') ?: null,
            'status' => in_array($request->query('status'), ['pass', 'fail'], true) ? $request->query('status') : null,
            'q'      => trim((string) $request->query('q')) ?: null,
        ];

        $attempts = AssessmentAttempt::query()
            ->whereNotNull('completed_at')
            ->with([
                'student:id,name,enrollment_number',
                'quiz:id,title,course_id,pass_percentage',
                'quiz.course:id,title',
            ])
            ->when($filters['quiz'], fn ($q, $id) => $q->where('module_assessment_id', $id))
            ->when($filters['status'] === 'pass', fn ($q) => $q->where('passed', true))
            ->when($filters['status'] === 'fail', fn ($q) => $q->where('passed', false))
            ->when($filters['q'], fn ($q, $term) => $q->whereHas(
                'student',
                fn ($s) => $s->where('name', 'like', "%{$term}%")->orWhere('enrollment_number', 'like', "%{$term}%")
            ))
            ->latest('completed_at')
            ->paginate(25)
            ->withQueryString();

        $quizzes = ModuleAssessment::orderBy('title')->get(['id', 'title']);

        return view('assessment::backend.assessment-results.index', compact('attempts', 'quizzes', 'filters'));
    }

    /**
     * Per-attempt review: summary + every presented question with the answer.
     */
    public function show(AssessmentAttempt $attempt): View
    {
        $attempt->load([
            'student:id,name,enrollment_number',
            'quiz:id,title,course_id,pass_percentage',
            'quiz.course:id,title',
            'answers.question',
        ]);

        return view('assessment::backend.assessment-results.show', compact('attempt'));
    }
}
