<?php

namespace Modules\Attendance\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Modules\Attendance\Services\AttendanceCalculator;
use Modules\Student\Models\Student;


class CloseAttendanceDayCommand extends Command
{
    protected $signature = 'attendance:close-day
                            {--date= : Day to close (Y-m-d), defaults to today}
                            {--center= : Limit to one center id}';

    protected $description = 'Compute Present/Half Day/Absent for every active student for the given day';

    public function handle(AttendanceCalculator $calculator): int
    {
        $date = Carbon::parse($this->option('date') ?: 'today')->startOfDay();

        $counts = [];

        
        Student::where('status', 1)
            ->whereNotNull('biometric_id')
            ->when($this->option('center'), fn ($q) => $q->where('center_id', (int) $this->option('center')))
            ->chunkById(500, function ($students) use ($calculator, $date, &$counts) {
                foreach ($students as $student) {
                    $row = $calculator->recompute($student->id, $date);
                    $counts[$row->status] = ($counts[$row->status] ?? 0) + 1;
                }
            });

        $this->info(sprintf(
            '%s closed — Present: %d, Half Day: %d, Absent: %d',
            $date->toDateString(),
            $counts[1] ?? 0,
            $counts[2] ?? 0,
            $counts[0] ?? 0,
        ));

        return self::SUCCESS;
    }
}
