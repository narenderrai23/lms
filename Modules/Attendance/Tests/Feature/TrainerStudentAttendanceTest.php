<?php

namespace Modules\Attendance\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Attendance\Models\StudentAttendance;
use Modules\Center\Models\Center;
use Modules\Student\Models\Student;
use Modules\Trainer\Models\Trainer;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Covers the trainer portal's view of student attendance: the biometric day
 * rows the admin screen shows, scoped to the students at the trainer's own
 * centers.
 */
class TrainerStudentAttendanceTest extends TestCase
{
    use RefreshDatabase;

    private Trainer $trainer;

    private Center $center;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('view_student_attendance', 'trainer');

        $this->center = Center::factory()->create();

        $this->trainer = Trainer::factory()->create();
        $this->trainer->centers()->attach($this->center->id);
        $this->trainer->givePermissionTo('view_student_attendance');
    }

    private function day(Student $student, string $date, int $status): StudentAttendance
    {
        return StudentAttendance::create([
            'student_id'     => $student->id,
            'date'           => $date,
            'check_in'       => $date.' 09:00:00',
            'check_out'      => $date.' 18:30:00',
            'worked_minutes' => 570,
            'status'         => $status,
        ]);
    }

    public function test_a_trainer_sees_the_attendance_of_students_at_their_centers(): void
    {
        $mine = Student::factory()->create(['name' => 'Asha Mine', 'center_id' => $this->center->id]);
        $this->day($mine, now()->toDateString(), StudentAttendance::STATUS_PRESENT);

        $this->actingAs($this->trainer, 'trainer')
            ->get(route('trainer.attendance.index'))
            ->assertOk()
            ->assertSee('Asha Mine');
    }

    public function test_students_at_other_centers_are_not_listed(): void
    {
        $other = Student::factory()->create([
            'name'      => 'Bina Elsewhere',
            'center_id' => Center::factory()->create()->id,
        ]);
        $this->day($other, now()->toDateString(), StudentAttendance::STATUS_PRESENT);

        $this->actingAs($this->trainer, 'trainer')
            ->get(route('trainer.attendance.index'))
            ->assertOk()
            ->assertDontSee('Bina Elsewhere');
    }

    public function test_the_status_filter_narrows_the_list(): void
    {
        $present = Student::factory()->create(['name' => 'Asha Present', 'center_id' => $this->center->id]);
        $absent  = Student::factory()->create(['name' => 'Ravi Absent', 'center_id' => $this->center->id]);

        $today = now()->toDateString();
        $this->day($present, $today, StudentAttendance::STATUS_PRESENT);
        $this->day($absent, $today, StudentAttendance::STATUS_ABSENT);

        $this->actingAs($this->trainer, 'trainer')
            ->get(route('trainer.attendance.index', ['status' => StudentAttendance::STATUS_PRESENT]))
            ->assertOk()
            ->assertSee('Asha Present')
            ->assertDontSee('Ravi Absent');
    }

    public function test_the_search_box_matches_a_students_enrolment_number(): void
    {
        $found = Student::factory()->create([
            'name'              => 'Asha Found',
            'enrollment_number' => 'STU900001',
            'center_id'         => $this->center->id,
        ]);
        $hidden = Student::factory()->create(['name' => 'Ravi Hidden', 'center_id' => $this->center->id]);

        $today = now()->toDateString();
        $this->day($found, $today, StudentAttendance::STATUS_PRESENT);
        $this->day($hidden, $today, StudentAttendance::STATUS_PRESENT);

        $this->actingAs($this->trainer, 'trainer')
            ->get(route('trainer.attendance.index', ['student' => 'STU900001']))
            ->assertOk()
            ->assertSee('Asha Found')
            ->assertDontSee('Ravi Hidden');
    }

    public function test_the_month_view_shows_one_of_the_trainers_students(): void
    {
        $student = Student::factory()->create(['name' => 'Asha Mine', 'center_id' => $this->center->id]);
        $this->day($student, now()->startOfMonth()->toDateString(), StudentAttendance::STATUS_PRESENT);

        $this->actingAs($this->trainer, 'trainer')
            ->get(route('trainer.attendance.show', $student->id))
            ->assertOk()
            ->assertSee('Asha Mine')
            ->assertSee(now()->format('F Y'));
    }

    public function test_the_month_view_is_closed_for_a_student_at_another_center(): void
    {
        $other = Student::factory()->create(['center_id' => Center::factory()->create()->id]);

        $this->actingAs($this->trainer, 'trainer')
            ->get(route('trainer.attendance.show', $other->id))
            ->assertNotFound();
    }

    public function test_the_screens_are_denied_without_the_permission(): void
    {
        $stranger = Trainer::factory()->create();
        $stranger->centers()->attach($this->center->id);

        $this->actingAs($stranger, 'trainer')
            ->get(route('trainer.attendance.index'))
            ->assertForbidden();
    }
}
