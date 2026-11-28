<?php

namespace Tests\Feature\Auth;

use App\Mail\LoginOtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Modules\Student\Models\Student;
use Tests\TestCase;

class LoginOtpTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_request_email_otp_and_authenticate(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'otp@example.com',
            'mobile' => '9873843270',
            'status' => 1,
        ]);

        $response = $this->post(route('admin.login.otp.send'), [
            'email' => $user->email,
            'method' => 'email',
        ]);

        $response->assertRedirect(route('admin.login.otp.verify'));

        // Queued, not sent: HandlesOtpLogin hands the mail to the queue.
        Mail::assertQueued(LoginOtpMail::class, function (LoginOtpMail $mail) use ($user) {
            return $mail->hasTo($user->email) && ! empty($mail->code);
        });

        $cacheKey = 'login_otp:admin:' . strtolower($user->email) . ':email';
        $code = Cache::get($cacheKey);

        $this->assertNotNull($code);

        $this->post(route('admin.login.otp.authenticate'), [
            'identifier' => $user->email,
            'method' => 'email',
            'otp_code' => $code,
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_student_can_request_sms_otp_and_authenticate(): void
    {
        Config::set('services.interakt.api_key', 'test-api-key');
        Config::set('services.interakt.login_otp_template', 'login_otp_template');
        Http::fake();

        $student = Student::factory()->create([
            'email' => 'otp-sms@example.com',
            'mobile' => '9873843270',
            'status' => 1,
        ]);

        $response = $this->post(route('student.login.otp.send'), [
            'mobile' => $student->mobile,
            'method' => 'sms',
        ]);

        $response->assertRedirect(route('student.login.otp.verify'));

        $cacheKey = 'login_otp:student:' . strtolower($student->mobile) . ':sms';
        $code = Cache::get($cacheKey);

        $this->assertNotNull($code);

        Http::assertSent(function ($request) use ($student, $code) {
            return $request->url() === 'https://api.interakt.ai/v1/public/message/'
                && $request['phoneNumber'] === $student->mobile
                // The approved Interakt login-OTP template takes a single body
                // value (the code) — Interakt rejects a mismatched param count.
                && $request['template']['bodyValues'] === [$code];
        });

        $this->post(route('student.login.otp.authenticate'), [
            'identifier' => $student->mobile,
            'method' => 'sms',
            'otp_code' => $code,
        ])->assertRedirect();

        $this->assertAuthenticatedAs($student, 'student');
    }
}
