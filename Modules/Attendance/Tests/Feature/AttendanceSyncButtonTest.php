<?php

namespace Modules\Attendance\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Modules\Attendance\Models\AttendancePunch;
use Modules\Student\Models\Student;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Covers the admin "Sync Now" button: backend.attendances.sync pulls today's
 * punches on demand instead of waiting for the hourly attendance:sync run.
 */
class AttendanceSyncButtonTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = 'http://device.example';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'attendance.device_api.base_url' => self::BASE,
            'attendance.device_api.key'      => 'device-key',
            'attendance.full_day_minutes'    => 540,
            'attendance.half_day_minutes'    => 270,
            'attendance.device_offsets'      => [],
        ]);

        foreach (['view_backend', 'view_attendances', 'edit_attendances'] as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $this->admin = User::factory()->create();
        $this->admin->givePermissionTo('view_backend', 'view_attendances', 'edit_attendances');
    }

    private function log(string $code, string $at): array
    {
        return [
            'EmployeeCode'     => $code,
            'LogDate'          => $at,
            'SerialNumber'     => 'DEV-1',
            'PunchDirection'   => ' ',
            'Temperature'      => 0.0,
            'TemperatureState' => 'Not Measured',
        ];
    }

    public function test_the_index_screen_offers_the_sync_button(): void
    {
        $this->actingAs($this->admin)
            ->get(route('backend.attendances.index'))
            ->assertOk()
            ->assertSee(route('backend.attendances.sync'));
    }

    public function test_sync_button_pulls_todays_punches(): void
    {
        $student = Student::factory()->create(['biometric_id' => '3049']);
        $today = now()->toDateString();

        Http::fake([self::BASE.'/api/v2/WebAPI/GetDeviceLogs*' => Http::response([
            $this->log('3049', $today.' 09:00:00'),
            $this->log('3049', $today.' 18:30:00'),
        ], 200)]);

        $this->actingAs($this->admin)
            ->post(route('backend.attendances.sync'))
            ->assertRedirect(route('backend.attendances.index'));

        $this->assertSame(2, AttendancePunch::where('student_id', $student->id)->count());
    }

    /** An offline machine must flash an error, not blow up with a 500. */
    public function test_sync_button_reports_an_unreachable_device(): void
    {
        Sleep::fake();

        Http::fake([
            self::BASE.'/api/v2/WebAPI/GetDeviceLogs*' => fn () => throw new ConnectionException(
                'cURL error 7: Failed to connect to device.example port 81',
            ),
        ]);

        $this->actingAs($this->admin)
            ->post(route('backend.attendances.sync'))
            ->assertRedirect(route('backend.attendances.index'));

        $this->assertSame(0, AttendancePunch::count());
    }

    public function test_sync_button_is_denied_without_the_edit_permission(): void
    {
        $viewer = User::factory()->create();
        $viewer->givePermissionTo('view_backend', 'view_attendances');

        $this->actingAs($viewer)
            ->post(route('backend.attendances.sync'))
            ->assertForbidden();
    }
}
