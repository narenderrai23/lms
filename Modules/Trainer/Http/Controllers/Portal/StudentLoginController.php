<?php

namespace Modules\Trainer\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Support\MagicLinkIssuer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Student\Models\Student;
use Modules\Trainer\Http\Controllers\Portal\Concerns\ScopesToTrainer;

/**
 * Trainer portal: mint a one-time login link for one of the trainer's own
 * students, so the roster's "Login as this student" button can open the
 * student's account in a new tab.
 *
 * Scope — the student must belong to a center this trainer is assigned to, so a
 * trainer can never reach a student outside their own centers. The minted token
 * is consumed by MagicLinkController::login(), the same endpoint the admin
 * panel's equivalent button posts to.
 *
 * Every issue is written to the activity log: this hands the trainer full
 * control of the student's account (assessments, progress, personal details),
 * so it needs to be attributable after the fact.
 */
class StudentLoginController extends Controller
{
    use ScopesToTrainer;

    public function store(Request $request, int $student, MagicLinkIssuer $issuer): JsonResponse
    {
        $trainer = $this->trainer();

        $student = Student::whereKey($student)
            ->whereIn('center_id', $this->centerIds($trainer))
            ->first();

        abort_if($student === null, 404);

        // MagicLinkController::login() refuses inactive accounts anyway; failing
        // here keeps the trainer from being handed a link that cannot work.
        abort_if((int) $student->status !== 1, 403, __('This student account is not active.'));

        activity('impersonation')
            ->causedBy($trainer)
            ->performedOn($student)
            ->withProperties(['guard' => 'trainer', 'ip' => $request->ip()])
            ->log('Trainer issued a login link for a student');

        return response()->json($issuer->issue(
            'student',
            $student->getKey(),
            __('Student'),
            $student->name ?? $student->email ?? (string) $student->getKey(),
        ));
    }
}
