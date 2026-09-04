<?php

namespace Modules\Attendance\Services;

use Carbon\Carbon;
use Modules\Attendance\Models\AttendancePunch;
use Modules\Student\Models\Student;


class PunchIngestor
{
    public function __construct(private AttendanceCalculator $calculator) {}

    public function ingest(array $punches): array
    {
        $studentIdsByCode = Student::whereIn('biometric_id', collect($punches)->pluck('biometric_id')->unique())
            ->pluck('id', 'biometric_id');

        $offsets = (array) config('attendance.device_offsets', []);


        $accepted = 0;
        $duplicates = 0;
        $daysToRecompute = [];

        foreach ($punches as $row) {
            $biometricId = (string) $row['biometric_id'];

            if (! isset($studentIdsByCode[$biometricId])) {
                continue; 
            }

            $studentId = $studentIdsByCode[$biometricId];
            $deviceId = $row['device_id'] ?? null;
            $punchedAt = Carbon::parse($row['punched_at']);

            if ($deviceId !== null && isset($offsets[$deviceId])) {
                $punchedAt->addMinutes((int) $offsets[$deviceId]);
            }

            $punch = AttendancePunch::firstOrCreate(
                ['biometric_id' => $biometricId, 'punched_at' => $punchedAt],
                [
                    'student_id' => $studentId,
                    'device_id'  => $deviceId,
                    'direction'  => $this->normaliseDirection($row['direction'] ?? null),
                ],
            );

            if ($punch->wasRecentlyCreated) {
                $accepted++;
            } else {
                $duplicates++;
            }

            $date = $punchedAt->toDateString();
            $daysToRecompute[$studentId][$date] = true;
        }

        $recomputedCount = 0;

        foreach ($daysToRecompute as $studentId => $dates) {
            foreach ($dates as $date => $ignored) {
                $this->calculator->recompute($studentId, $date);
                $recomputedCount++;
            }
        }

        return [
            'accepted'          => $accepted,
            'duplicates'        => $duplicates,
            'days_recalculated' => $recomputedCount,
        ];
    }

    private function normaliseDirection(?string $direction): ?string
    {
        $direction = strtolower(trim((string) $direction));

        return in_array($direction, ['in', 'out'], true) ? $direction : null;
    }
}
