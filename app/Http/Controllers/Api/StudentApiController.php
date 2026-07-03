<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreStudentApiRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Center\Models\Center;
use Modules\Course\Models\Course;
use Modules\Student\Models\Student;
use Modules\Student\Services\StudentWelcomeMailer;

/**
 * Server-to-server API for the billing portal to create LMS students.
 *
 * Auth: a static shared key enforced by the billing.key middleware (see
 * routes/api.php). No password is accepted — the student receives the welcome
 * email and sets their own password via the reset flow.
 */
class StudentApiController extends Controller
{
    public function store(StoreStudentApiRequest $request, StudentWelcomeMailer $mailer): JsonResponse
    {
        $data = $request->safe()->only([
            'name', 'email', 'mobile',
            'preferred_language', 'gender', 'date_of_birth', 'address',
        ]);
        $data['status'] = 1; // Active

        // Resolve the human-readable center code to the id stored on the student
        // (the code is validated to exist, so this always finds a row).
        $data['center_id'] = Center::where('code', $request->input('center_code'))->value('id');

        // Resolve course codes to ids to enrol the student (codes validated to exist).
        $courseIds = Course::whereIn('code', (array) $request->input('course_codes', []))
            ->pluck('id')
            ->values();

        $student = DB::transaction(function () use ($data, $courseIds) {
            $student = Student::create($data);

            foreach ($courseIds as $courseId) {
                $student->enrollments()->create([
                    'course_id'  => $courseId,
                    'started_at' => now(),
                    'status'     => 1, // Active
                ]);
            }

            return $student;
        });

        $emailSent = $mailer->send($student);

        Log::info('Billing API created student', [
            'student_id'   => $student->id,
            'external_ref' => $request->input('external_ref'),
            'courses'      => $courseIds->all(),
        ]);

        return response()->json([
            'status' => 'created',
            'data'   => [
                'id'                  => $student->id,
                'name'                => $student->name,
                'email'               => $student->email,
                'mobile'              => $student->mobile,
                'center_code'         => $request->input('center_code'),
                'center_id'           => $student->center_id,
                'enrolled_course_ids' => $courseIds->all(),
                'welcome_email_sent'  => $emailSent,
                'external_ref'        => $request->input('external_ref'),
            ],
        ], 201);
    }
}
