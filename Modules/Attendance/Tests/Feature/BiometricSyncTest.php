<?php

namespace Modules\Attendance\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Modules\Attendance\Models\AttendancePunch;
use Modules\Attendance\Models\StudentAttendance;
use Modules\Attendance\Services\BiometricDeviceClient;
use Modules\Student\Models\Student;
use RuntimeException;
use Tests\TestCase;

/**
 * Covers the pull path: attendance:sync → BiometricDeviceClient → PunchIngestor.
 * Fixtures mirror the vendor's real payload shape, including the blank
 * PunchDirection every device in this fleet sends.
 */
class BiometricSyncTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = 'http://device.example';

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
    }

    private function log(string $code, string $at, string $serial = 'DEV-1', string $direction = ' '): array
    {
        return [
            'EmployeeCode'     => $code,
            'LogDate'          => $at,
            'SerialNumber'     => $serial,
            'PunchDirection'   => $direction,
            'Temperature'      => 0.0,
            'TemperatureState' => 'Not Measured',
        ];
    }

    private function fakeLogs(array $rows): void
    {
        Http::fake([self::BASE.'/api/v2/WebAPI/GetDeviceLogs*' => Http::response($rows, 200)]);
    }

    public function test_sync_ingests_logs_and_computes_attendance(): void
    {
        $student = Student::factory()->create(['biometric_id' => '3049']);

        $this->fakeLogs([
            $this->log('3049', '2026-04-01 09:00:00'),
            $this->log('3049', '2026-04-01 13:15:00'),
            $this->log('3049', '2026-04-01 18:30:00'),
        ]);

        $this->artisan('attendance:sync', ['--date' => '2026-04-01'])->assertSuccessful();

        $row = StudentAttendance::where('student_id', $student->id)->firstOrFail();

        $this->assertSame('09:00:00', $row->check_in->format('H:i:s'));
        $this->assertSame('18:30:00', $row->check_out->format('H:i:s'));
        $this->assertSame(570, $row->worked_minutes);
        $this->assertSame(StudentAttendance::STATUS_PRESENT, $row->status);
    }

    public function test_blank_punch_direction_is_stored_as_null(): void
    {
        Student::factory()->create(['biometric_id' => '3049']);

        $this->fakeLogs([
            $this->log('3049', '2026-04-01 09:00:00', direction: ' '),
            $this->log('3049', '2026-04-01 18:30:00', direction: ''),
        ]);

        $this->artisan('attendance:sync', ['--date' => '2026-04-01'])->assertSuccessful();

        $this->assertSame(2, AttendancePunch::whereNull('direction')->count());
    }

    public function test_rerunning_a_sync_does_not_double_count(): void
    {
        $student = Student::factory()->create(['biometric_id' => '3049']);

        $this->fakeLogs([
            $this->log('3049', '2026-04-01 09:00:00'),
            $this->log('3049', '2026-04-01 18:30:00'),
        ]);

        $this->artisan('attendance:sync', ['--date' => '2026-04-01'])->assertSuccessful();
        $this->artisan('attendance:sync', ['--date' => '2026-04-01'])->assertSuccessful();

        $this->assertSame(2, AttendancePunch::count());
        $this->assertSame(1, StudentAttendance::where('student_id', $student->id)->count());
    }

    public function test_unmapped_employee_codes_are_discarded(): void
    {
        $this->fakeLogs([
            $this->log('9999', '2026-04-01 09:00:00'),
            $this->log('9999', '2026-04-01 18:30:00'),
        ]);

        $this->artisan('attendance:sync', ['--date' => '2026-04-01'])
            ->assertSuccessful();

        $this->assertSame(0, AttendancePunch::count());
        $this->assertSame(0, StudentAttendance::count());
    }

    public function test_mapping_a_student_later_and_resyncing_computes_the_day(): void
    {
        $this->fakeLogs([
            $this->log('9999', '2026-04-01 09:00:00'),
            $this->log('9999', '2026-04-01 18:30:00'),
        ]);

        $this->artisan('attendance:sync', ['--date' => '2026-04-01'])->assertSuccessful();
        $this->assertSame(0, AttendancePunch::count());
        $this->assertSame(0, StudentAttendance::count());

        $student = Student::factory()->create(['biometric_id' => '9999']);
        $this->artisan('attendance:sync', ['--date' => '2026-04-01'])->assertSuccessful();

        $this->assertSame(
            StudentAttendance::STATUS_PRESENT,
            StudentAttendance::where('student_id', $student->id)->value('status'),
        );
    }

    /** A bad key comes back as HTTP 200 with a bare JSON string, not a 401. */
    public function test_string_error_body_is_treated_as_a_failure(): void
    {
        Http::fake([
            self::BASE.'/api/v2/WebAPI/GetDeviceLogs*' => Http::response('"API key is not correct"', 200, ['Content-Type' => 'application/json']),
        ]);

        $this->artisan('attendance:sync', ['--date' => '2026-04-01'])
            ->expectsOutputToContain('API key is not correct')
            ->assertFailed();

        $this->assertSame(0, AttendancePunch::count());
    }

    /** An offline device throws ConnectionException, which is not a RuntimeException. */
    public function test_unreachable_device_fails_cleanly_instead_of_crashing(): void
    {
        Sleep::fake();

        Http::fake([
            self::BASE.'/api/v2/WebAPI/GetDeviceLogs*' => fn () => throw new ConnectionException(
                'cURL error 7: Failed to connect to device.example port 81',
            ),
        ]);

        $this->artisan('attendance:sync', ['--date' => '2026-04-01'])
            ->expectsOutputToContain('Biometric API is unreachable')
            ->assertFailed();

        $this->assertSame(0, AttendancePunch::count());
    }

    public function test_unconfigured_api_fails_loudly(): void
    {
        config(['attendance.device_api.key' => '']);

        $this->expectException(RuntimeException::class);

        app(BiometricDeviceClient::class)->logsForDay(now());
    }

    public function test_device_offset_shifts_that_devices_punches_only(): void
    {
        config(['attendance.device_offsets' => ['UTC-DEV' => 330]]);

        $shifted = Student::factory()->create(['biometric_id' => '111']);
        $normal  = Student::factory()->create(['biometric_id' => '222']);

        $this->fakeLogs([
            // Device on UTC: 03:30 and 13:00 become 09:00 and 18:30 IST.
            $this->log('111', '2026-04-01 03:30:00', serial: 'UTC-DEV'),
            $this->log('111', '2026-04-01 13:00:00', serial: 'UTC-DEV'),
            $this->log('222', '2026-04-01 09:00:00', serial: 'DEV-1'),
            $this->log('222', '2026-04-01 18:30:00', serial: 'DEV-1'),
        ]);

        $this->artisan('attendance:sync', ['--date' => '2026-04-01'])->assertSuccessful();

        $this->assertSame(
            '09:00:00',
            StudentAttendance::where('student_id', $shifted->id)->value('check_in')->format('H:i:s'),
        );
        $this->assertSame(
            '09:00:00',
            StudentAttendance::where('student_id', $normal->id)->value('check_in')->format('H:i:s'),
        );
    }

    public function test_range_sync_fetches_each_day_separately(): void
    {
        Student::factory()->create(['biometric_id' => '3049']);
        $this->fakeLogs([]);

        $this->artisan('attendance:sync', ['--from' => '2026-04-01', '--to' => '2026-04-03'])
            ->assertSuccessful();

        Http::assertSentCount(3);
    }

    public function test_rejects_an_inverted_range(): void
    {
        $this->artisan('attendance:sync', ['--from' => '2026-04-05', '--to' => '2026-04-01'])
            ->assertFailed();
    }

    public function test_rows_without_an_employee_code_or_date_are_skipped(): void
    {
        Student::factory()->create(['biometric_id' => '3049']);

        $this->fakeLogs([
            $this->log('', '2026-04-01 09:00:00'),
            $this->log('3049', ''),
            $this->log('3049', '2026-04-01 09:00:00'),
        ]);

        $this->artisan('attendance:sync', ['--date' => '2026-04-01'])->assertSuccessful();

        $this->assertSame(1, AttendancePunch::count());
    }
}
