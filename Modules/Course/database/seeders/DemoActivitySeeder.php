<?php

namespace Modules\Course\database\seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Modules\Assessment\Models\AssessmentAttempt;
use Modules\Assessment\Models\ModuleAssessment;
use Modules\Course\Models\ContentView;
use Modules\Course\Models\ContentWatchSession;
use Modules\Course\Models\CourseEnrollment;

/**
 * Fabricates realistic learner *behaviour* so the dashboards have something to
 * draw. The catalogue (courses, modules, lessons, questions) is already
 * populated; what's missing is watch sessions and assessment attempts.
 *
 *   php artisan db:seed --class="Modules\Course\database\seeders\DemoActivitySeeder"
 *
 * REFUSES TO RUN IN PRODUCTION. This writes fake learning records against real
 * student accounts — harmless on a dev box, corrupting on a live one. Override
 * only if you are certain:
 *
 *   php artisan db:seed --class=... --force   (still blocked; see below)
 *
 * There is no override. If you genuinely need this on a non-local environment,
 * change APP_ENV for the run or delete the guard deliberately.
 *
 * DESTRUCTIVE. Re-running deletes ALL content_views, content_watch_sessions and
 * in-window assessment_attempts for every enrollment it seeds — not just rows a
 * previous run created — then writes a fresh set. That is what makes the result
 * reproducible instead of accumulating, but it means any genuine watch history
 * on this database is lost. Dev boxes only; the production guard above is the
 * only thing standing between this and real learner records.
 */
class DemoActivitySeeder extends Seeder
{
    /** Weeks of history to fabricate — matches the dashboard's heatmap window. */
    private const WEEKS = 12;

    /** Deterministic seed, so re-running produces the same shape. */
    private const SEED = 20260720;

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command->error('DemoActivitySeeder refuses to run in production.');

            return;
        }

        mt_srand(self::SEED);

        $enrollments = CourseEnrollment::with('course.modules.contents')->get();

        if ($enrollments->isEmpty()) {
            $this->command->warn('No enrollments found — seed courses and students first.');

            return;
        }

        $from = now()->subWeeks(self::WEEKS)->startOfWeek();

        $this->command->info("Seeding demo activity from {$from->toDateString()} to today…");

        $views = $this->seedWatchHistory($enrollments, $from);
        $attempts = $this->seedAttempts($enrollments, $from);

        $this->command->info("Done — {$views} watch sessions, {$attempts} assessment attempts.");
    }

    /**
     * Build a plausible study pattern per enrollment: mostly weekdays, a couple
     * of dormant stretches, occasional long weekend sessions.
     */
    private function seedWatchHistory($enrollments, Carbon $from): int
    {
        // Full wipe of watch history for the enrollments being seeded.
        //
        // Deleting only the demo sessions is not enough: ContentView is a
        // cumulative row, so a previous run's watch_percent and completed_at
        // survive and every lesson stays "completed" however little this run
        // watches. Resetting the counters in place is not enough either, since
        // views created by earlier runs linger and skew the composition.
        //
        // So this drops the view rows outright. That DESTROYS REAL WATCH
        // HISTORY for these enrollments — which is the intended behaviour for a
        // demo seeder on a dev box, and the reason for the production guard.
        $viewIds = ContentView::whereIn('course_enrollment_id', $enrollments->pluck('id'))->pluck('id');

        if ($viewIds->isNotEmpty()) {
            ContentWatchSession::whereIn('content_view_id', $viewIds)->delete();
            ContentView::whereIn('id', $viewIds)->delete();
            $this->command->warn("  wiped {$viewIds->count()} existing content_views for these enrollments");
        }

        $created = 0;

        foreach ($enrollments as $enrollment) {
            $lessons = $enrollment->course->modules
                ->flatMap->contents
                ->where('type', 'video')
                ->values();

            if ($lessons->isEmpty()) {
                continue;
            }

            // Each learner gets their own rhythm: how often they show up, how
            // long they sit down for, and how far through the course they get.
            $diligence = mt_rand(35, 80) / 100;   // chance of studying on a weekday
            $stamina   = mt_rand(8, 40);          // typical minutes per sitting

            // Learners work a frontier: they finish a lesson before moving on,
            // and they stop somewhere short of the end. Without this the seeder
            // completes every lesson and the composition chart degenerates into
            // one solid "Completed" segment.
            $reach  = max(1, (int) ceil($lessons->count() * mt_rand(30, 85) / 100));
            $cursor = 0;

            for ($day = $from->copy(); $day->lte(now()); $day->addDay()) {
                $isWeekend = $day->isWeekend();
                $chance = $isWeekend ? $diligence * 0.45 : $diligence;

                if (mt_rand(1, 100) > $chance * 100) {
                    continue;
                }

                // One to three sittings that day.
                $sittings = mt_rand(1, $isWeekend ? 3 : 2);

                for ($s = 0; $s < $sittings; $s++) {
                    // Once the frontier is reached the learner revisits earlier
                    // lessons rather than stopping. Breaking out here instead
                    // would front-load every session into the first weeks and
                    // leave the 30-day trend chart empty.
                    $replay = $cursor >= $reach;
                    $lesson = $replay ? $lessons[mt_rand(0, $reach - 1)] : $lessons[$cursor];

                    $view = $this->viewFor($enrollment, $lesson);
                    $spent = max(60, (int) round($stamina * 60 * (mt_rand(50, 150) / 100)));
                    $startedAt = $day->copy()->setTime(mt_rand(7, 22), mt_rand(0, 59));

                    ContentWatchSession::create([
                        'content_view_id' => $view->id,
                        'session_token'   => 'demo-'.$view->id.'-'.$startedAt->timestamp.'-'.$s,
                        'started_at'      => $startedAt,
                        'start_seconds'   => 0,
                        'end_seconds'     => $spent,
                        'start_percent'   => 0,
                        'end_percent'     => min(100, (int) round($spent / max(1, $view->duration_seconds) * 100)),
                        'spent_seconds'   => $spent,
                    ]);
                    $created++;

                    // Roll the cumulative view row forward the way WatchSync
                    // would. A replay adds wall-clock time and a play count but
                    // no new unique coverage — that is exactly the distinction
                    // total_watch_seconds vs watched_seconds exists to record.
                    $view->total_watch_seconds += $spent;
                    if (! $replay) {
                        $view->watched_seconds = min(
                            (int) $view->duration_seconds,
                            (int) $view->watched_seconds + $spent
                        );
                    }
                    $view->watch_percent = min(100, (int) round(
                        $view->watched_seconds / max(1, $view->duration_seconds) * 100
                    ));
                    $view->play_count++;
                    $view->last_viewed_at = $startedAt;
                    $view->first_viewed_at = $view->first_viewed_at ?? $startedAt;
                    $view->first_played_at = $view->first_played_at ?? $startedAt;
                    if ($view->watch_percent >= 90 && $view->completed_at === null) {
                        $view->completed_at = $startedAt;
                    }
                    $view->save();

                    // Move to the next lesson only once this one is done, so the
                    // lesson the learner is mid-way through stays "in progress".
                    if ($view->watch_percent >= 90) {
                        $cursor++;
                    }
                }
            }
        }

        return $created;
    }

    /** Find or create the cumulative view row this session belongs to. */
    private function viewFor(CourseEnrollment $enrollment, $lesson): ContentView
    {
        return ContentView::firstOrCreate(
            [
                'course_enrollment_id' => $enrollment->id,
                'course_content_id'    => $lesson->id,
            ],
            [
                // Lessons rarely carry a stored duration yet; assume 6–18 min so
                // the percent maths has something sane to divide by.
                'duration_seconds' => mt_rand(360, 1080),
                'watched_seconds'  => 0,
                'watch_percent'    => 0,
            ]
        );
    }

    /**
     * A few attempts per quiz, trending upward — learners generally improve on
     * retakes, and a flat random scatter would look synthetic.
     */
    private function seedAttempts($enrollments, Carbon $from): int
    {
        AssessmentAttempt::whereBetween('completed_at', [$from, now()])->delete();

        $created = 0;

        foreach ($enrollments as $enrollment) {
            $quizzes = ModuleAssessment::where('course_id', $enrollment->course_id)
                ->where('is_published', true)
                ->get();

            foreach ($quizzes as $quiz) {
                $tries = mt_rand(1, 3);
                $base  = mt_rand(35, 65);

                for ($i = 0; $i < $tries; $i++) {
                    // Each retake gains ground, with some noise.
                    $pct = min(100, $base + $i * mt_rand(8, 22) + mt_rand(-6, 6));
                    $total = max(1, (int) ($quiz->question_count ?: 10));
                    $score = (int) round($total * $pct / 100);
                    $completedAt = $from->copy()
                        ->addDays(mt_rand(0, max(1, $from->diffInDays(now()))))
                        ->setTime(mt_rand(9, 21), mt_rand(0, 59));

                    AssessmentAttempt::create([
                        'module_assessment_id' => $quiz->id,
                        'student_id'           => $enrollment->student_id,
                        'score'                => $score,
                        'total_questions'      => $total,
                        'percentage'           => $pct,
                        'passed'               => $pct >= (int) ($quiz->pass_percentage ?: 70),
                        'started_at'           => $completedAt->copy()->subMinutes(mt_rand(4, 25)),
                        'completed_at'         => $completedAt,
                    ]);
                    $created++;
                }
            }
        }

        return $created;
    }
}
