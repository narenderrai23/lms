<?php

namespace Modules\Attendance\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Modules\Attendance\Services\BiometricDeviceClient;
use Modules\Attendance\Services\PunchIngestor;
use RuntimeException;

class SyncBiometricLogsCommand extends Command
{
    protected $signature = 'attendance:sync
                            {--date= : Single day to sync (Y-m-d), defaults to today}
                            {--from= : Start of a range (Y-m-d)}
                            {--to= : End of a range (Y-m-d), defaults to --from}';

    protected $description = 'Fetch biometric device logs from the vendor API and compute attendance';

    public function handle(BiometricDeviceClient $client, PunchIngestor $ingestor): int
    {
        [$from, $to] = $this->range();

        if ($from->gt($to)) {
            $this->error('from date can not be greater then to date');

            return self::FAILURE;
        }

        $totalAccepted = 0;
        $totalDuplicates = 0;
        $totalDays = 0;

        for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
            try {
                $rows = $client->logsForDay($day);
            } catch (RuntimeException $e) {
                $this->error($day->toDateString().': '.$e->getMessage());

                return self::FAILURE;
            }

            $result = $ingestor->ingest($rows);

            $totalAccepted += $result['accepted'];
            $totalDuplicates += $result['duplicates'];
            $totalDays += $result['days_recalculated'];

            $this->line(sprintf(
                '  %s  fetched %4d  new %4d  dup %4d  days %4d',
                $day->toDateString(),
                count($rows),
                $result['accepted'],
                $result['duplicates'],
                $result['days_recalculated'],
            ));
        }

        $this->newLine();
        $this->info(sprintf(
            'Synced %s -> %s: %d new punches, %d duplicates, %d student-days recalculated.',
            $from->toDateString(),
            $to->toDateString(),
            $totalAccepted,
            $totalDuplicates,
            $totalDays,
        ));

        return self::SUCCESS;
    }

    private function range(): array
    {
        if ($this->option('from')) {
            $from = Carbon::parse($this->option('from'))->startOfDay();
            $to = Carbon::parse($this->option('to') ?: $this->option('from'))->startOfDay();

            return [$from, $to];
        }

        $day = Carbon::parse($this->option('date') ?: 'today')->startOfDay();

        return [$day, $day->copy()];
    }
}
