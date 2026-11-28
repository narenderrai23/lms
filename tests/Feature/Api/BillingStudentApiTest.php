<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Modules\Center\Models\Center;
use Modules\Course\Models\Course;
use Modules\Student\Models\Student;
use Tests\TestCase;

/**
 * Feature tests for the billing → LMS student-create API: POST /api/v1/students.
 *
 * Auth is the static shared key (config services.billing.api_key); the billing
 * portal passes a center_code + optional course_codes, which the controller
 * resolves to ids. Email is optional; mobile is required and unique.
 *
 * NOTE: run these against MySQL, not the phpunit.xml default of in-memory SQLite —
 * some migrations use MySQL-only SQL (CONCAT/LPAD, SHOW COLUMNS/INDEX). e.g.:
 *   DB_CONNECTION=mysql DB_DATABASE=vibes_lms_test php artisan test --filter=BillingStudentApiTest
 */
class BillingStudentApiTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'test-billing-key';

    private const URL = '/api/v1/students';

    protected function setUp(): void
    {
        parent::setUp();

        // Configure a known API key so the billing.key middleware accepts our calls.
        config()->set('services.billing.api_key', self::KEY);
    }

    /** Auth + JSON headers, optionally overridden (e.g. a wrong key). */
    private function headers(array $override = []): array
    {
        return array_merge([
            'Authorization' => 'Bearer '.self::KEY,
            'Accept'        => 'application/json',
        ], $override);
    }

    private function makeCenter(string $code = 'CTR1'): Center
    {
        return Center::factory()->create(['code' => $code]);
    }

    private function makeCourse(string $code = 'CRS1'): Course
    {
        return Course::factory()->create(['code' => $code]);
    }

    // ── Auth ─────────────────────────────────────────────────────────────

    public function test_request_without_api_key_is_unauthorized(): void
    {
        $this->postJson(self::URL, [], ['Accept' => 'application/json'])
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Unauthorized.']);
    }

    public function test_request_with_wrong_api_key_is_unauthorized(): void
    {
        $this->postJson(self::URL, [], $this->headers(['Authorization' => 'Bearer wrong-key']))
            ->assertUnauthorized();
    }

    // ── Validation ───────────────────────────────────────────────────────

    public function test_missing_required_fields_fail_validation(): void
    {
        $this->postJson(self::URL, [], $this->headers())
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'mobile', 'center_code']);
    }

    public function test_invalid_center_code_is_rejected(): void
    {
        $this->postJson(self::URL, [
            'name'        => 'X',
            'mobile'      => '+919800000010',
            'center_code' => 'NO-SUCH-CENTER',
        ], $this->headers())
            ->assertStatus(422)
            ->assertJsonValidationErrors(['center_code']);
    }

    public function test_invalid_course_code_is_rejected(): void
    {
        $this->makeCenter('CTR1');

        $this->postJson(self::URL, [
            'name'         => 'X',
            'mobile'       => '+919800000011',
            'center_code'  => 'CTR1',
            'course_codes' => ['NOPE'],
        ], $this->headers())
            ->assertStatus(422)
            ->assertJsonValidationErrors(['course_codes.0']);
    }

    public function test_duplicate_mobile_is_rejected(): void
    {
        $center = $this->makeCenter('CTR1');
        Student::factory()->create(['mobile' => '+919800000012', 'center_id' => $center->id]);

        $this->postJson(self::URL, [
            'name'        => 'Dup',
            'mobile'      => '+919800000012',
            'center_code' => 'CTR1',
        ], $this->headers())
            ->assertStatus(422)
            ->assertJsonValidationErrors(['mobile']);
    }

    // ── Happy path ───────────────────────────────────────────────────────

    public function test_creates_student_resolving_center_and_course_codes(): void
    {
        Mail::fake();
        $center = $this->makeCenter('CTR1');
        $course = $this->makeCourse('CRS1');

        $response = $this->postJson(self::URL, [
            'name'         => 'Jane Doe',
            'email'        => 'jane@example.com',
            'mobile'       => '+919800000013',
            'center_code'  => 'CTR1',
            'course_codes' => ['CRS1'],
            'external_ref' => 'BILL-1',
        ], $this->headers());

        $response->assertCreated()
            ->assertJsonPath('status', 'created')
            ->assertJsonPath('data.center_code', 'CTR1')
            ->assertJsonPath('data.center_id', $center->id)
            ->assertJsonPath('data.enrolled_course_ids', [$course->id])
            ->assertJsonPath('data.external_ref', 'BILL-1');

        $student = Student::where('mobile', '+919800000013')->firstOrFail();
        $this->assertSame($center->id, $student->center_id);
        $this->assertSame('jane@example.com', $student->email);

        // Enrolled in the resolved course.
        $this->assertDatabaseHas('course_enrollments', [
            'student_id' => $student->id,
            'course_id'  => $course->id,
        ]);

        // Students have no password at all: the column was dropped, they sign
        // in with a one-time code.
        $this->assertArrayNotHasKey('password', $student->getAttributes());
    }

    public function test_email_is_optional(): void
    {
        Mail::fake();
        $this->makeCenter('CTR1');

        $this->postJson(self::URL, [
            'name'        => 'No Email Student',
            'mobile'      => '+919800000014',
            'center_code' => 'CTR1',
        ], $this->headers())
            ->assertCreated()
            ->assertJsonPath('data.email', null)
            ->assertJsonPath('data.welcome_email_sent', false);

        $this->assertDatabaseHas('students', [
            'mobile' => '+919800000014',
            'email'  => null,
        ]);
    }
}
