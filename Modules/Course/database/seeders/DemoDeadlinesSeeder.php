<?php

namespace Modules\Course\database\seeders;

use Illuminate\Database\Seeder;
use Modules\Course\Models\CourseEnrollment;

/**
 * Gives active enrollments a course-access expiry date, so the dashboard's
 * "Upcoming" card has deadlines to list.
 *
 *   php artisan db:seed --class="Modules\Course\database\seeders\DemoDeadlinesSeeder"
 *
 * The card reads enrollment `expires_at`:
 *
 *   $deadlines = $enrollments
 *       ->filter(fn ($e) => $e->expires_at && $e->expires_at->isFuture())
 *       ->sortBy('expires_at')->take(4);
 *
 * so it renders blank whenever a student's enrollments have a null or already
 * past expiry — which is the state most demo data lands in.
 *
 * NON-DESTRUCTIVE. Only fills rows whose expires_at is null or in the past;
 * a date already in the future is left alone. Re-running is a no-op once every
 * enrollment has a live deadline.
 *
 * Dates come from a fixed ladder rather than at random, so the card always
 * shows a useful spread — including at least one inside seven days, which is
 * the branch that renders the urgent rose badge.
 */
class DemoDeadlinesSeeder extends Seeder
{
    /**
     * Days from today, cycled across enrollments. Deliberately front-loaded so
     * the urgent styling is always exercised.
     */
    private const LADDER = [4, 9, 18, 33, 52, 78, 104];

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command->error('DemoDeadlinesSeeder refuses to run in production.');

            return;
        }

        // active() already drops enrollments whose access has lapsed, so query
        // the table directly — otherwise the rows most in need of a fresh date
        // are the ones filtered out before we can see them.
        $enrollments = CourseEnrollment::query()
            ->where('status', 1)
            ->orderBy('id')
            ->get();

        if ($enrollments->isEmpty()) {
            $this->command->warn('No active enrollments found.');

            return;
        }

        $updated = 0;
        $skipped = 0;
        $rung = 0;

        foreach ($enrollments as $enrollment) {
            if ($enrollment->expires_at && $enrollment->expires_at->isFuture()) {
                $skipped++;

                continue;
            }

            $days = self::LADDER[$rung % count(self::LADDER)];
            $rung++;

            $enrollment->expires_at = now()->addDays($days)->endOfDay();
            $enrollment->save();
            $updated++;

            $this->command->line(sprintf(
                '  enrollment #%d (student %d) expires in %d days — %s',
                $enrollment->id,
                $enrollment->student_id,
                $days,
                $enrollment->expires_at->toDateString()
            ));
        }

        $this->command->info("Done — {$updated} deadlines set, {$skipped} already live.");
    }
}
