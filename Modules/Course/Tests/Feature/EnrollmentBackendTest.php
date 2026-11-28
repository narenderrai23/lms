<?php

namespace Modules\Course\Tests\Feature;

use App\Models\User;
use Database\Seeders\AuthTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseEnrollment;
use Modules\Course\Models\CourseModule;
use Modules\Course\Models\ModuleCompletion;
use Modules\Student\Models\Student;
use Tests\TestCase;

class EnrollmentBackendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Roles/permissions + super-admin user (id = 1), mirroring CourseBackendTest.
        $this->seed(AuthTableSeeder::class);

        $this->actingAs(User::whereId(1)->first());
    }

    public function test_admin_can_enroll_a_student_in_a_course(): void
    {
        $student = Student::factory()->create();
        $course = Course::factory()->create();

        $response = $this->post('/admin/enrollments', [
            'student_id' => $student->id,
            'course_id' => $course->id,
            'started_at' => '2026-06-01',
            'status' => 1,
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('course_enrollments', [
            'student_id' => $student->id,
            'course_id' => $course->id,
            'status' => 1,
        ]);
    }

    public function test_a_student_cannot_be_enrolled_twice_in_the_same_course(): void
    {
        $student = Student::factory()->create();
        $course = Course::factory()->create();

        CourseEnrollment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'status' => 1,
        ]);

        $response = $this->post('/admin/enrollments', [
            'student_id' => $student->id,
            'course_id' => $course->id,
            'status' => 1,
        ]);

        $response->assertSessionHasErrors('student_id');
        $this->assertSame(1, CourseEnrollment::where('student_id', $student->id)
            ->where('course_id', $course->id)->count());
    }

    public function test_expiry_must_not_predate_start(): void
    {
        $student = Student::factory()->create();
        $course = Course::factory()->create();

        $response = $this->post('/admin/enrollments', [
            'student_id' => $student->id,
            'course_id' => $course->id,
            'started_at' => '2026-06-10',
            'expires_at' => '2026-06-01',
            'status' => 1,
        ]);

        $response->assertSessionHasErrors('expires_at');
        $this->assertDatabaseCount('course_enrollments', 0);
    }

    public function test_admin_can_update_enrollment_status_and_dates(): void
    {
        $enrollment = $this->makeEnrollment();

        $this->put("/admin/enrollments/{$enrollment->id}", [
            'started_at' => '2026-06-01',
            'expires_at' => '2026-07-01',
            'status' => 3,
        ])->assertSessionHasNoErrors()
            ->assertRedirect("/admin/enrollments/{$enrollment->id}");

        $this->assertDatabaseHas('course_enrollments', [
            'id' => $enrollment->id,
            'status' => 3,
        ]);
    }

    public function test_admin_can_unenroll(): void
    {
        $enrollment = $this->makeEnrollment();

        $this->delete("/admin/enrollments/{$enrollment->id}")
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('course_enrollments', ['id' => $enrollment->id]);
    }

    public function test_redirect_hint_returns_to_course_show(): void
    {
        $student = Student::factory()->create();
        $course = Course::factory()->create();

        $this->post('/admin/enrollments', [
            'student_id' => $student->id,
            'course_id' => $course->id,
            'status' => 1,
            'redirect' => 'course',
        ])->assertRedirect("/admin/courses/{$course->id}");
    }

    public function test_marking_a_module_complete_drives_progress(): void
    {
        $enrollment = $this->makeEnrollment();
        $module = CourseModule::create([
            'course_id' => $enrollment->course_id,
            'title' => 'Module 1',
            'position' => 1,
            'kind' => 'theory',
            'requires_trainer_approval' => false,
        ]);

        $this->assertSame(0, $enrollment->fresh()->progressPercent());

        $this->post("/admin/enrollments/{$enrollment->id}/module", [
            'course_module_id' => $module->id,
            'action' => 'complete',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('module_completions', [
            'course_enrollment_id' => $enrollment->id,
            'course_module_id' => $module->id,
        ]);
        $this->assertSame(100, $enrollment->fresh()->progressPercent());
    }

    public function test_trainer_gated_module_needs_approval_to_count(): void
    {
        $enrollment = $this->makeEnrollment();
        $module = CourseModule::create([
            'course_id' => $enrollment->course_id,
            'title' => 'Gated',
            'position' => 1,
            'kind' => 'assessment',
            'requires_trainer_approval' => true,
        ]);

        // Completed but not yet approved → still 0%.
        ModuleCompletion::create([
            'course_enrollment_id' => $enrollment->id,
            'course_module_id' => $module->id,
            'completed_at' => now(),
            'trainer_approved' => false,
        ]);
        $this->assertSame(0, $enrollment->fresh()->progressPercent());

        // Approve → counts.
        $this->post("/admin/enrollments/{$enrollment->id}/module", [
            'course_module_id' => $module->id,
            'action' => 'approve',
        ])->assertSessionHasNoErrors();

        $this->assertSame(100, $enrollment->fresh()->progressPercent());
    }

    public function test_student_show_page_lists_enrollments(): void
    {
        $enrollment = $this->makeEnrollment();

        $this->get("/admin/students/{$enrollment->student_id}")
            ->assertOk()
            ->assertSee($enrollment->course->title);
    }

    private function makeEnrollment(): CourseEnrollment
    {
        $student = Student::factory()->create();
        $course = Course::factory()->create();

        return CourseEnrollment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'status' => 1,
        ]);
    }
}
