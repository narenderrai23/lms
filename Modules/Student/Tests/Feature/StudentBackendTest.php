<?php

namespace Modules\Student\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Center\Models\Center;
use Modules\Course\Models\Course;
use Modules\Student\Models\Student;
use Tests\TestCase;

class StudentBackendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\AuthTableSeeder::class);
        $this->actingAs(User::whereId(1)->first());
    }

    public function test_store_validation_rejects_missing_required_fields(): void
    {
        $this->post('/admin/students', ['name' => 'Only Name'])
            ->assertSessionHasErrors(['email', 'mobile', 'center_id', 'status', 'courses']);

        $this->assertDatabaseMissing('students', ['name' => 'Only Name']);
    }

    public function test_store_creates_student_and_enrolls_in_courses(): void
    {
        $center = Center::factory()->create();
        $course = Course::factory()->create();

        $this->post('/admin/students', [
            'name'      => 'New Student',
            'email'     => 'new.student@example.com',
            'mobile'    => '9000000000',
            'center_id' => $center->id,
            'status'    => 1,
            'courses'   => [$course->id],
        ])->assertSessionHasNoErrors();

        $student = Student::where('email', 'new.student@example.com')->first();

        $this->assertNotNull($student);
        $this->assertSame($center->id, $student->center_id);
        $this->assertSame(1, $student->enrollments()->count());
        $this->assertSame($course->id, $student->enrollments()->first()->course_id);
    }

    public function test_update_allows_same_email_for_the_same_student(): void
    {
        $center = Center::factory()->create();
        $student = Student::factory()->create(['center_id' => $center->id]);

        $this->patch("/admin/students/{$student->id}", [
            'name'      => 'Updated Name',
            'email'     => $student->email, // unchanged — unique rule must ignore self
            'mobile'    => '9111111111',
            'center_id' => $center->id,
            'status'    => 1,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Updated Name', $student->fresh()->name);
    }
}
