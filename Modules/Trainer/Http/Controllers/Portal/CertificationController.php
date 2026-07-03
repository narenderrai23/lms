<?php

namespace Modules\Trainer\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Assessment\Models\AssessmentAttempt;
use Modules\Assessment\Models\ModuleAssessment;
use Modules\Course\Models\Certificate;
use Modules\Course\Models\CourseEnrollment;
use Modules\Trainer\Http\Controllers\Portal\Concerns\ScopesToTrainer;

/**
 * Trainer portal: evaluation & certification.
 *
 * A student is eligible for a course certificate once they have completed every
 * module AND passed the course's final assessment (when one exists). The trainer
 * reviews eligible students and issues the certificate; the issued record carries
 * a unique number and is printable.
 */
class CertificationController extends Controller
{
    use ScopesToTrainer;

    public function index(): View
    {
        $centerIds = $this->centerIds();

        $enrollments = CourseEnrollment::with([
                'student:id,name,enrollment_number,center_id',
                'course:id,title',
                'course.modules',
            ])
            ->whereHas('student', fn ($q) => $q->whereIn('center_id', $centerIds))
            ->where('status', '!=', 0)
            ->get();

        // Which (student, course) pairs already hold a certificate.
        $issuedKeys = Certificate::whereHas('student', fn ($q) => $q->whereIn('center_id', $centerIds))
            ->get(['student_id', 'course_id'])
            ->keyBy(fn ($c) => $c->student_id.'-'.$c->course_id);

        $eligible = collect();

        foreach ($enrollments as $enrollment) {
            $key = $enrollment->student_id.'-'.$enrollment->course_id;
            if ($issuedKeys->has($key)) {
                continue; // already certified — shown in the issued list below
            }

            $eval = $this->evaluate($enrollment);
            if ($eval['eligible']) {
                $enrollment->final_percentage = $eval['final_pct'];
                $enrollment->has_final_exam   = $eval['final_exam'] !== null;
                $eligible->push($enrollment);
            }
        }

        $certificates = Certificate::with(['student:id,name,enrollment_number', 'course:id,title'])
            ->whereHas('student', fn ($q) => $q->whereIn('center_id', $centerIds))
            ->latest('issued_at')
            ->get();

        return view('trainer::portal.certificates.index', [
            'eligible'     => $eligible->values(),
            'certificates' => $certificates,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer'],
            'course_id'  => ['required', 'integer'],
            'remarks'    => ['nullable', 'string', 'max:255'],
        ]);

        $centerIds  = $this->centerIds();
        $enrollment = CourseEnrollment::with(['student:id,center_id', 'course.modules'])
            ->where('student_id', $data['student_id'])
            ->where('course_id', $data['course_id'])
            ->firstOrFail();

        abort_unless(in_array((int) $enrollment->student?->center_id, $centerIds, true), 403);

        // Guard against a duplicate (also enforced by the unique index).
        if (Certificate::where('student_id', $data['student_id'])->where('course_id', $data['course_id'])->exists()) {
            flash(__('This student already has a certificate for this course.'))->warning();

            return back();
        }

        // Re-verify eligibility server-side — never trust the button alone.
        $eval = $this->evaluate($enrollment);
        if (! $eval['eligible']) {
            flash(__('This student is not yet eligible for a certificate.'))->error();

            return back();
        }

        $trainer = $this->trainer();

        Certificate::create([
            'student_id'       => $enrollment->student_id,
            'course_id'        => $enrollment->course_id,
            'batch_id'         => $enrollment->batch_id,
            'certificate_no'   => Certificate::nextNumber(),
            'issued_by'        => $trainer->id,
            'issued_by_name'   => $trainer->name,
            'issued_at'        => now(),
            'final_percentage' => $eval['final_pct'],
            'remarks'          => $data['remarks'] ?? null,
            'status'           => 1,
        ]);

        flash(__('Certificate issued.'))->success();

        return redirect()->route('trainer.certificates.index');
    }

    public function show(int $certificate): View
    {
        $centerIds   = $this->centerIds();
        $certificate = Certificate::with(['student', 'course', 'batch:id,name'])->findOrFail($certificate);

        abort_unless(in_array((int) $certificate->student?->center_id, $centerIds, true), 403);

        return view('trainer::portal.certificates.show', compact('certificate'));
    }

    public function destroy(int $certificate): RedirectResponse
    {
        $centerIds   = $this->centerIds();
        $certificate = Certificate::with('student:id,center_id')->findOrFail($certificate);

        abort_unless(in_array((int) $certificate->student?->center_id, $centerIds, true), 403);

        // Revoke (keep the record + number) rather than hard-delete.
        $certificate->update(['status' => 0]);

        flash(__('Certificate revoked.'))->success();

        return back();
    }

    /**
     * Evaluate a student's eligibility for their course certificate.
     *
     * @return array{eligible: bool, progress: int, final_exam: ?ModuleAssessment, final_pct: ?float}
     */
    private function evaluate(CourseEnrollment $enrollment): array
    {
        $progress = $enrollment->progressPercent();

        $finalExam = ModuleAssessment::where('course_id', $enrollment->course_id)
            ->whereNull('course_module_id')
            ->where('is_published', true)
            ->first();

        $passed = null;
        if ($finalExam) {
            $passed = AssessmentAttempt::where('student_id', $enrollment->student_id)
                ->where('module_assessment_id', $finalExam->id)
                ->where('passed', true)
                ->orderByDesc('percentage')
                ->first();
        }

        $eligible = $progress >= 100 && ($finalExam === null || $passed !== null);

        return [
            'eligible'   => $eligible,
            'progress'   => $progress,
            'final_exam' => $finalExam,
            'final_pct'  => $passed?->percentage !== null ? (float) $passed->percentage : null,
        ];
    }
}
