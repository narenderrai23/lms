<?php

namespace Modules\Attendance\Tests\Feature;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Attendance\Models\StudentAttendance;
use Modules\Student\Models\Student;
use Tests\TestCase;

/**
 * The student portal's own attendance calendar. Thin now that the month grid
 * lives in MonthlyAttendance — this pins the numbers that service produces.
 */
class StudentAttendanceCalendarTest extends TestCase
{
    use RefreshDatabase;

    /** A Thursday; 6 and 13 Sept are Sundays and 12 Sept is the second Saturday. */
    private const TODAY = '2026-09-17 10:00:00';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse(self::TODAY));
    }

    private function days(Student $student, array $dates, int $status): void
    {
        foreach ($dates as $date) {
            StudentAttendance::create([
                'student_id'     => $student->id,
                'date'           => $date,
                'check_in'       => $date.' 09:00:00',
                'check_out'      => $date.' 18:30:00',
                'worked_minutes' => 570,
                'status'         => $status,
            ]);
        }
    }

    public function test_the_calendar_summarises_the_current_month(): void
    {
        $student = Student::factory()->create();

        $this->days($student, ['2026-09-01', '2026-09-02'], StudentAttendance::STATUS_PRESENT);
        $this->days($student, ['2026-09-03'], StudentAttendance::STATUS_HALF_DAY);
        $this->days($student, ['2026-09-04'], StudentAttendance::STATUS_ABSENT);
        // Off days: excluded from every counter below.
        $this->days($student, ['2026-09-06', '2026-09-12'], StudentAttendance::STATUS_ABSENT);

        $response = $this->actingAs($student, 'student')
            ->get(route('student.portal.attendance.calendar'))
            ->assertOk();

        $this->assertSame(2, $response->viewData('present'));
        $this->assertSame(1, $response->viewData('half'));
        $this->assertSame(1, $response->viewData('absent'));
        $this->assertSame(4, $response->viewData('tracked'));
        $this->assertSame(62.5, $response->viewData('percentage'));
        $this->assertSame('September 2026', $response->viewData('monthLabel'));
    }

    public function test_another_month_can_be_requested(): void
    {
        $student = Student::factory()->create();
        $this->days($student, ['2026-08-03'], StudentAttendance::STATUS_PRESENT);

        $response = $this->actingAs($student, 'student')
            ->get(route('student.portal.attendance.calendar', ['month' => '2026-08']))
            ->assertOk();

        $this->assertSame('August 2026', $response->viewData('monthLabel'));
        $this->assertSame(1, $response->viewData('present'));
    }

    /** A month that isn't YYYY-MM falls back to the current one instead of erroring. */
    public function test_a_malformed_month_falls_back_to_today(): void
    {
        $student = Student::factory()->create();

        $this->actingAs($student, 'student')
            ->get(route('student.portal.attendance.calendar', ['month' => 'not-a-month']))
            ->assertOk()
            ->assertViewHas('monthLabel', 'September 2026');
    }
}
