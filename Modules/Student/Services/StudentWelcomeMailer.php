<?php

namespace Modules\Student\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Modules\MailManager\Models\EmailTemplate;
use Modules\Student\Models\Student;

/**
 * Sends the "welcome" email to a newly created student — the message that lets
 * them set their password via the reset flow. Extracted so the admin create
 * screen and the billing API onboard a student the exact same way.
 *
 * MailManager is an optional module, so this degrades cleanly (returns false)
 * when the template feature or a matching 'welcome' template is unavailable.
 */
class StudentWelcomeMailer
{
    /** @return bool true when a welcome email was actually dispatched. */
    public function send(Student $student): bool
    {
        if (! class_exists(EmailTemplate::class)) {
            return false;
        }

        $template = EmailTemplate::findByKey('welcome');

        if (! $template || empty($student->email)) {
            return false;
        }

        $rendered = $template->render([
            'name'      => $student->name,
            'email'     => $student->email,
            'mobile'    => $student->mobile,
            'app_name'  => config('app.name'),
            'reset_url' => route('student.login'),
        ]);

        try {
            Mail::html($rendered['body'], function ($message) use ($student, $rendered) {
                $message->to($student->email)->subject($rendered['subject']);
            });

            return true;
        } catch (\Throwable $e) {
            Log::warning("Welcome email failed for student {$student->id}: ".$e->getMessage());

            return false;
        }
    }
}
