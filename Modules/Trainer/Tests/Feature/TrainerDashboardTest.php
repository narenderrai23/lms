<?php

namespace Modules\Trainer\Tests\Feature;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Attendance\Models\StudentAttendance;
use Modules\Center\Models\Center;
use Modules\Student\Models\Student;
use Modules\Trainer\Models\Trainer;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Covers the trainer dashboard's "today" and "needs attention" panels: the
 * attendance-so-far card and the month-to-date low-attendance alert, both
 * scoped to the trainer's own centers.
 */
class TrainerDashboardTest extends TestCase
{
    use RefreshDatabase;

    /** A Thursday, far enough into the month that the low-attendance rule has data. */
    private const TODAY = '2026-09-17 10:00:00';

    /** Working days at the start of that month — no Sunday, no second Saturday. */
    private const WORKING_DAYS = ['2026-09-01', '2026-09-02', '2026-09-03', '2026-09-04', '2026-09-05', '2026-09-07'];

    private Trainer $trainer;

    private Center $center;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse(self::TODAY));

        Permission::findOrCreate('view_dashboard', 'trainer');

        $this->center  = Center::factory()->create();
        $this->trainer = Trainer::factory()->create();
        $this->trainer->centers()->attach($this->center->id);
        $this->trainer->givePermissionTo('view_dashboard');
    }

    private function student(string $name, ?int $centerId = null): Student
    {
        return Student::factory()->create([
            'name'      => $name,
            'center_id' => $centerId ?? $this->center->id,
        ]);
    }

    private function days(Student $student, array $dates, int $status): void
    {
        foreach ($dates as $date) {
            StudentAttendance::create([
                'student_id'     => $student->id,
                'date'           => $date,
                'check_in'       => $date.' 09:00:00',
                'check_out'      => $date.' 18:30:00',
                'worked_minutes' => $status === StudentAttendance::STATUS_PRESENT ? 570 : 0,
                'status'         => $status,
            ]);
        }
    }

    public function test_the_dashboard_renders_todays_attendance(): void
    {
        $student = $this->student('Asha Present');
        $this->days($student, ['2026-09-17'], StudentAttendance::STATUS_PRESENT);

        $response = $this->actingAs($this->trainer, 'trainer')
            ->get(route('trainer.dashboard'))
            ->assertOk()
            ->assertSee(__('Attendance Today'));

        $this->assertSame(1, $response->viewData('attendanceToday')['present']);
        $this->assertSame(1, $response->viewData('attendanceToday')['roster']);
    }

    public function test_todays_attendance_ignores_students_at_other_centers(): void
    {
        $outsider = $this->student('Bina Elsewhere', Center::factory()->create()->id);
        $this->days($outsider, ['2026-09-17'], StudentAttendance::STATUS_PRESENT);

        $response = $this->actingAs($this->trainer, 'trainer')
            ->get(route('trainer.dashboard'))
            ->assertOk();

        $this->assertSame(0, $response->viewData('attendanceToday')['present']);
        $this->assertSame(0, $response->viewData('attendanceToday')['roster']);
    }

    public function test_a_student_below_the_mark_is_flagged_for_attention(): void
    {
        $struggling = $this->student('Ravi Struggling');
        $this->days($struggling, self::WORKING_DAYS, StudentAttendance::STATUS_ABSENT);

        $response = $this->actingAs($this->trainer, 'trainer')
            ->get(route('trainer.dashboard'))
            ->assertOk()
            ->assertSee('Ravi Struggling');

        $low = $response->viewData('lowAttendance');

        $this->assertCount(1, $low);
        $this->assertSame(0.0, $low->first()['percentage']);
        $this->assertSame(6, $low->first()['tracked']);
    }

    public function test_a_student_meeting_the_mark_is_not_flagged(): void
    {
        $fine = $this->student('Asha Fine');
        $this->days($fine, self::WORKING_DAYS, StudentAttendance::STATUS_PRESENT);

        $response = $this->actingAs($this->trainer, 'trainer')
            ->get(route('trainer.dashboard'))
            ->assertOk()
            ->assertSee(__('All clear — nothing needs your attention right now.'));

        $this->assertCount(0, $response->viewData('lowAttendance'));
    }

    /** Too few tracked days for a percentage to mean anything yet. */
    public function test_a_student_with_only_a_couple_of_days_is_not_flagged(): void
    {
        $newcomer = $this->student('Nina New');
        $this->days($newcomer, ['2026-09-15', '2026-09-16'], StudentAttendance::STATUS_ABSENT);

        $response = $this->actingAs($this->trainer, 'trainer')
            ->get(route('trainer.dashboard'))
            ->assertOk();

        $this->assertCount(0, $response->viewData('lowAttendance'));
    }

    public function test_off_days_do_not_count_towards_the_percentage(): void
    {
        $student = $this->student('Om Offday');

        // Present every working day, absent on the Sundays and the second
        // Saturday — the off days must not drag the figure below the mark.
        $this->days($student, self::WORKING_DAYS, StudentAttendance::STATUS_PRESENT);
        $this->days($student, ['2026-09-06', '2026-09-12', '2026-09-13'], StudentAttendance::STATUS_ABSENT);

        $response = $this->actingAs($this->trainer, 'trainer')
            ->get(route('trainer.dashboard'))
            ->assertOk();

        $this->assertCount(0, $response->viewData('lowAttendance'));
    }
}
