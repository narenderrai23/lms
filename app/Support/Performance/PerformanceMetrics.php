<?php

namespace App\Support\Performance;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The shared performance engine behind all four dashboards.
 *
 * Three metric families — engagement (video watching), attainment (assessment
 * scores) and attendance — each computed once here and narrowed to an audience
 * by a PerformanceScope. Every return value is already shaped for
 * public/assets/js/lms-charts.js: lists of {key,label,value,title}.
 *
 * DESIGN: aggregate in SQL, not in PHP.
 * The student dashboard could afford to hydrate its whole content tree and fold
 * it in memory; the admin scope spans every learner on the platform and cannot.
 * So each method below is a small number of GROUP BY queries whose cost is
 * bounded by the number of *result rows*, not the number of students. Only
 * cheap, already-aggregated rows are ever folded in PHP.
 *
 * TIMEZONE: Laravel writes timestamps in config('app.timezone') (Asia/Kolkata
 * here), not UTC, so SQL DATE() buckets agree with Carbon's toDateString().
 * Do not "fix" this by converting in SQL.
 *
 * FRESHNESS: content_views/content_watch_sessions are drained from Redis by
 * SyncWatchHistoryJob once a minute, so engagement figures lag ~1 minute and
 * stall entirely if Horizon or the scheduler is down.
 */
class PerformanceMetrics
{
    /** Days in the watch-activity trend. */
    public const TREND_DAYS = 30;

    /** Whole weeks in the calendar heatmap — also the widest window we query. */
    public const HEATMAP_WEEKS = 12;

    /** Lessons that are not sequential coursework and never count toward progress. */
    private const UNTRACKED_TYPES = ['reel', 'faq'];

    /** How long aggregate scopes are cached. Single-student scopes are not cached. */
    private const CACHE_SECONDS = 300;

    public function __construct(private readonly PerformanceScope $scope)
    {
    }

    public static function for(PerformanceScope $scope): self
    {
        return new self($scope);
    }

    // ---------------------------------------------------------------- helpers

    /**
     * Enrollment-rooted base query: active enrollments belonging to live
     * students, narrowed to the scope. Everything progress-related builds on it.
     */
    private function enrollments(): Builder
    {
        $q = DB::table('course_enrollments as ce')
            ->join('students as s', 's.id', '=', 'ce.student_id')
            ->whereNull('s.deleted_at')
            ->where('ce.status', 1)
            ->where(function ($w) {
                $w->whereNull('ce.expires_at')->orWhere('ce.expires_at', '>', now());
            });

        return $this->scope->apply($q);
    }

    /**
     * Memoize aggregate scopes only. A student's own figures are one indexed
     * query away and change on every heartbeat, so caching them would trade
     * nothing for staleness.
     *
     * The locale is part of the key because these payloads carry translated
     * labels ("Completed", "Present", …) baked in — without it, switching
     * language would serve the previous locale's strings until the entry aged
     * out.
     */
    private function remember(string $key, callable $fn): mixed
    {
        if ($this->scope->isSingleStudent()) {
            return $fn();
        }

        return Cache::remember(
            $this->scope->cacheKey().':'.$key.':'.app()->getLocale(),
            now()->addSeconds(self::CACHE_SECONDS),
            $fn
        );
    }

    /** Zero-filled ISO-date => seconds map, so charts keep their empty days. */
    private function zeroFilled(Carbon $from, Carbon $to): array
    {
        $out = [];
        for ($d = $from->copy()->startOfDay(); $d->lte($to); $d->addDay()) {
            $out[$d->toDateString()] = 0;
        }

        return $out;
    }

    // ------------------------------------------------------------- engagement

    /**
     * Video-watching activity over the heatmap window.
     *
     * One GROUP BY query returns day => seconds; the 30-day trend, the 12-week
     * calendar and the weekday rhythm are all slices of that single result, so
     * widening any of them costs no extra queries.
     *
     * @return array{trend:array, calendar:array, weekday:array, totalSeconds:int, spark:array, activeDays:int, streak:int}
     */
    public function engagement(): array
    {
        return $this->remember('engagement', function () {
            $from = now()->subWeeks(self::HEATMAP_WEEKS)->startOfWeek();
            $days = $this->zeroFilled($from, now());

            if (! $this->scope->isEmpty()) {
                $rows = $this->scope->apply(
                    DB::table('content_watch_sessions as cws')
                        ->join('content_views as cv', 'cv.id', '=', 'cws.content_view_id')
                        ->join('course_enrollments as ce', 'ce.id', '=', 'cv.course_enrollment_id')
                        ->join('students as s', 's.id', '=', 'ce.student_id')
                        ->whereNull('s.deleted_at')
                        ->where('cws.started_at', '>=', $from)
                )
                    ->groupBy('day')
                    ->selectRaw('DATE(cws.started_at) as day, SUM(cws.spent_seconds) as seconds')
                    ->pluck('seconds', 'day');

                foreach ($rows as $day => $seconds) {
                    // A session books all of its seconds to the day it started,
                    // so one running past midnight is not split.
                    if (array_key_exists($day, $days)) {
                        $days[$day] = (int) $seconds;
                    }
                }
            }

            $trendFrom = now()->subDays(self::TREND_DAYS - 1)->startOfDay();
            $trendDays = array_filter(
                $days,
                fn ($day) => $day >= $trendFrom->toDateString(),
                ARRAY_FILTER_USE_KEY
            );

            return [
                'trend'        => $this->asColumns($trendDays),
                'calendar'     => $this->asCalendar($days),
                'weekday'      => $this->asWeekday($days),
                'totalSeconds' => (int) array_sum($days),
                'spark'        => array_values(array_map(fn ($s) => (int) round($s / 60), $trendDays)),
                'activeDays'   => count(array_filter($trendDays)),
                'streak'       => $this->streak($days),
            ];
        });
    }

    /** @param array<string,int> $days */
    private function asColumns(array $days): array
    {
        $out = [];
        foreach ($days as $day => $seconds) {
            $date  = Carbon::parse($day);
            $out[] = [
                'key'   => $day,
                'label' => $date->format('j M'),
                'value' => (int) $seconds,
                'title' => $date->format('D, j M Y'),
            ];
        }

        return $out;
    }

    /** @param array<string,int> $days */
    private function asCalendar(array $days): array
    {
        $out = [];
        foreach ($days as $day => $seconds) {
            $out[] = [
                'date'  => $day,
                'value' => (int) $seconds,
                'label' => Carbon::parse($day)->format('D, j M Y'),
            ];
        }

        return $out;
    }

    /**
     * Which weekdays this audience actually studies on. Derived from the daily
     * buckets rather than a DAYOFWEEK()/strftime() query, which would need a
     * different dialect on MySQL and sqlite.
     *
     * @param array<string,int> $days
     */
    private function asWeekday(array $days): array
    {
        $names  = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        $totals = array_fill(0, 7, 0);

        foreach ($days as $day => $seconds) {
            // Carbon dayOfWeek is Sunday-based; shift so Monday is index 0.
            $idx = (Carbon::parse($day)->dayOfWeek + 6) % 7;
            $totals[$idx] += (int) $seconds;
        }

        $out = [];
        foreach ($names as $i => $name) {
            $out[] = ['key' => $name, 'label' => $name, 'value' => $totals[$i], 'title' => $name];
        }

        return $out;
    }

    /**
     * Consecutive active days ending today, with a one-day grace so the streak
     * survives until today's first lesson.
     *
     * @param array<string,int> $days
     */
    private function streak(array $days): int
    {
        $active = array_keys(array_filter($days));
        if ($active === []) {
            return 0;
        }

        $active = array_flip($active);
        $cursor = now();

        if (! isset($active[$cursor->toDateString()])) {
            $cursor = $cursor->copy()->subDay();
        }

        $streak = 0;
        while (isset($active[$cursor->toDateString()])) {
            $streak++;
            $cursor = $cursor->copy()->subDay();
        }

        return $streak;
    }

    // --------------------------------------------------------------- progress

    /**
     * Course progress and lesson composition.
     *
     * Three queries regardless of audience size: per-course lesson totals, a
     * per-enrollment viewed count, and per-enrollment video figures. Progress
     * per enrollment is viewed/total — the same definition as
     * CourseEnrollment::contentProgressPercent(), reproduced in SQL because
     * that method needs the hydrated content tree.
     *
     * @return array{avgProgress:int, courseBars:array, lessonStates:array, videos:array, learners:int, courses:int}
     */
    public function progress(): array
    {
        return $this->remember('progress', function () {
            if ($this->scope->isEmpty()) {
                return $this->emptyProgress();
            }

            // 1. Trackable lessons per course.
            $courseTotals = DB::table('course_contents as cc')
                ->join('course_modules as cm', 'cm.id', '=', 'cc.course_module_id')
                ->whereNull('cc.deleted_at')
                ->whereNull('cm.deleted_at')
                ->whereNotIn('cc.type', self::UNTRACKED_TYPES)
                ->groupBy('cm.course_id')
                ->selectRaw('cm.course_id, COUNT(*) as total')
                ->pluck('total', 'cm.course_id');

            // 2. Lessons actually opened, per enrollment.
            //
            //    The joins mirror CourseEnrollment::contentProgressPercent()
            //    exactly, and every clause matters: the numerator must exclude
            //    reels/FAQs, soft-deleted contents and soft-deleted modules
            //    (all three are already excluded from the denominator above),
            //    and cm.course_id = ce.course_id reproduces that method's
            //    intersect() against the course's own content list. Drop any of
            //    them and progress reads a point or two high.
            $rows = $this->enrollments()
                ->join('courses as c', 'c.id', '=', 'ce.course_id')
                ->leftJoin('content_views as cv', function ($j) {
                    $j->on('cv.course_enrollment_id', '=', 'ce.id')
                        ->whereNotNull('cv.first_viewed_at');
                })
                ->leftJoin('course_contents as cc', function ($j) {
                    $j->on('cc.id', '=', 'cv.course_content_id')
                        ->whereNull('cc.deleted_at')
                        ->whereNotIn('cc.type', self::UNTRACKED_TYPES);
                })
                ->leftJoin('course_modules as cm', function ($j) {
                    $j->on('cm.id', '=', 'cc.course_module_id')
                        ->on('cm.course_id', '=', 'ce.course_id')
                        ->whereNull('cm.deleted_at');
                })
                ->whereNull('c.deleted_at')
                ->groupBy('ce.id', 'ce.course_id', 'c.title')
                ->selectRaw(
                    'ce.id as enrollment_id, ce.course_id, c.title as course_title, '
                    .'SUM(CASE WHEN cm.id IS NOT NULL THEN 1 ELSE 0 END) as viewed'
                )
                ->get();

            $videos = $this->videoTotals();

            // Per-enrollment percent, then averaged per course for the bars.
            $byCourse = [];
            $percents = [];

            foreach ($rows as $row) {
                $total   = (int) ($courseTotals[$row->course_id] ?? 0);
                $percent = $total > 0 ? min(100, (int) round($row->viewed / $total * 100)) : 0;

                $percents[] = $percent;

                $byCourse[$row->course_id] ??= ['title' => $row->course_title, 'sum' => 0, 'n' => 0];
                $byCourse[$row->course_id]['sum'] += $percent;
                $byCourse[$row->course_id]['n']++;
            }

            $courseBars = [];
            foreach ($byCourse as $courseId => $c) {
                $avg = (int) round($c['sum'] / max(1, $c['n']));
                $courseBars[] = [
                    'key'   => $courseId,
                    'label' => Str::limit((string) $c['title'], 22),
                    'value' => $avg,
                    // Aggregate scopes average many learners, so say how many.
                    'title' => $this->scope->isSingleStudent()
                        ? $c['title']
                        : $c['title'].' — '.$avg.'%, '.$c['n'].' '.Str::plural('learner', $c['n']),
                ];
            }

            usort($courseBars, fn ($a, $b) => $b['value'] <=> $a['value']);

            return [
                'avgProgress'  => $percents === [] ? 0 : (int) round(array_sum($percents) / count($percents)),
                'courseBars'   => $courseBars,
                'lessonStates' => $this->lessonStates($videos),
                'videos'       => $videos,
                'learners'     => $this->scope->isSingleStudent() ? 1 : $this->learnerCount(),
                'courses'      => count($byCourse),
            ];
        });
    }

    /**
     * Video figures across the scope. `started`/`completed` come from
     * content_views; `total` is the number of video lessons the audience's
     * courses contain, counted per enrollment so a course with 10 videos and
     * 3 learners contributes 30.
     */
    private function videoTotals(): array
    {
        // Same soft-delete and own-course guards as the progress numerator: a
        // removed video must not inflate started/completed, since the total it
        // is measured against excludes it.
        $watched = $this->enrollments()
            ->leftJoin('content_views as cv', 'cv.course_enrollment_id', '=', 'ce.id')
            ->leftJoin('course_contents as cc', function ($j) {
                $j->on('cc.id', '=', 'cv.course_content_id')
                    ->whereNull('cc.deleted_at')
                    ->where('cc.type', '=', 'video');
            })
            ->leftJoin('course_modules as cm', function ($j) {
                $j->on('cm.id', '=', 'cc.course_module_id')
                    ->on('cm.course_id', '=', 'ce.course_id')
                    ->whereNull('cm.deleted_at');
            })
            ->selectRaw(
                'SUM(CASE WHEN cm.id IS NOT NULL AND cv.watched_seconds > 0 THEN 1 ELSE 0 END) as started, '
                .'SUM(CASE WHEN cm.id IS NOT NULL AND cv.completed_at IS NOT NULL THEN 1 ELSE 0 END) as completed, '
                .'SUM(CASE WHEN cm.id IS NOT NULL THEN cv.total_watch_seconds ELSE 0 END) as watch_seconds'
            )
            ->first();

        $videoPerCourse = DB::table('course_contents as cc')
            ->join('course_modules as cm', 'cm.id', '=', 'cc.course_module_id')
            ->whereNull('cc.deleted_at')
            ->whereNull('cm.deleted_at')
            ->where('cc.type', 'video')
            ->groupBy('cm.course_id')
            ->selectRaw('cm.course_id, COUNT(*) as total')
            ->pluck('total', 'cm.course_id');

        $enrolledCourses = $this->enrollments()
            ->groupBy('ce.course_id')
            ->selectRaw('ce.course_id, COUNT(*) as learners')
            ->pluck('learners', 'ce.course_id');

        $total = 0;
        foreach ($enrolledCourses as $courseId => $learners) {
            $total += (int) ($videoPerCourse[$courseId] ?? 0) * (int) $learners;
        }

        return [
            'total'        => $total,
            'started'      => (int) ($watched->started ?? 0),
            'completed'    => (int) ($watched->completed ?? 0),
            'watchSeconds' => (int) ($watched->watch_seconds ?? 0),
        ];
    }

    /**
     * Completed / in progress / not started, as ordered segments for the
     * stacked bar. `started` includes completed lessons, so they are separated
     * here to stop the segments double-counting.
     */
    private function lessonStates(array $videos): array
    {
        $done       = $videos['completed'];
        $inProgress = max(0, $videos['started'] - $done);

        return [
            'segments' => [
                ['label' => __('Completed'), 'value' => $done],
                ['label' => __('In progress'), 'value' => $inProgress],
                ['label' => __('Not started'), 'value' => max(0, $videos['total'] - $videos['started'])],
            ],
            'total' => $videos['total'],
            'done'  => $done,
        ];
    }

    private function learnerCount(): int
    {
        return (int) $this->enrollments()->distinct()->count('ce.student_id');
    }

    private function emptyProgress(): array
    {
        return [
            'avgProgress'  => 0,
            'courseBars'   => [],
            'lessonStates' => $this->lessonStates(['total' => 0, 'started' => 0, 'completed' => 0]),
            'videos'       => ['total' => 0, 'started' => 0, 'completed' => 0, 'watchSeconds' => 0],
            'learners'     => 0,
            'courses'      => 0,
        ];
    }

    // ------------------------------------------------------------ assessments

    /**
     * Assessment attainment.
     *
     * Attempts are tied to a student and an assessment, not to an enrollment,
     * so they are joined back to course_enrollments on (student_id, course_id).
     * That pair is unique on course_enrollments, so the join cannot fan out.
     *
     * For a single learner the individual attempts are returned as line points;
     * for aggregate scopes that would be thousands of points, so a daily
     * average trend is returned instead.
     *
     * @return array{attempts:int, avg:int, passRate:int, passMark:int, points:array, topics:array}
     */
    public function assessments(): array
    {
        return $this->remember('assessments', function () {
            if ($this->scope->isEmpty()) {
                return [
                    'attempts' => 0, 'passed' => 0, 'avg' => 0, 'passRate' => 0,
                    'passMark' => 70, 'points' => [], 'topics' => [],
                ];
            }

            $base = fn () => $this->scope->apply(
                DB::table('assessment_attempts as aa')
                    ->join('module_assessments as ma', 'ma.id', '=', 'aa.module_assessment_id')
                    ->join('students as s', 's.id', '=', 'aa.student_id')
                    ->join('course_enrollments as ce', function ($j) {
                        $j->on('ce.student_id', '=', 'aa.student_id')
                            ->on('ce.course_id', '=', 'ma.course_id');
                    })
                    ->whereNull('s.deleted_at')
                    ->whereNull('ma.deleted_at')
                    ->whereNotNull('aa.completed_at')
            );

            $summary = $base()->selectRaw(
                'COUNT(*) as attempts, AVG(aa.percentage) as avg_pct, '
                .'SUM(CASE WHEN aa.passed = 1 THEN 1 ELSE 0 END) as passed, '
                .'AVG(ma.pass_percentage) as pass_mark'
            )->first();

            $attempts = (int) ($summary->attempts ?? 0);

            return [
                'attempts' => $attempts,
                'passed'   => (int) ($summary->passed ?? 0),
                'avg'      => (int) round((float) ($summary->avg_pct ?? 0)),
                'passRate' => $attempts > 0 ? (int) round(($summary->passed / $attempts) * 100) : 0,
                'passMark' => (int) round((float) ($summary->pass_mark ?? 70)),
                'points'   => $this->scope->isSingleStudent()
                    ? $this->attemptPoints($base())
                    : $this->attemptTrend($base()),
                'topics'   => $this->topicWeakness(),
            ];
        });
    }

    /** One point per attempt, newest last, tone-coded pass/fail. */
    private function attemptPoints(Builder $q): array
    {
        return $q->orderBy('aa.completed_at')
            ->selectRaw('aa.id, aa.percentage, aa.passed, aa.completed_at, ma.title')
            ->get()
            ->map(fn ($a) => [
                'key'   => $a->id,
                'label' => Carbon::parse($a->completed_at)->format('j M'),
                'value' => (float) $a->percentage,
                'title' => ($a->title ?? __('Assessment')).' — '
                           .($a->passed ? __('Passed') : __('Failed')).', '
                           .Carbon::parse($a->completed_at)->format('j M Y'),
                // Tone pairs with the pass/fail wording in the title, so colour
                // never carries the meaning on its own.
                'tone'  => $a->passed ? '#0ca30c' : '#d03b3b',
            ])->values()->all();
    }

    /** Daily mean score — the aggregate stand-in for per-attempt points. */
    private function attemptTrend(Builder $q): array
    {
        return $q->where('aa.completed_at', '>=', now()->subDays(self::TREND_DAYS - 1)->startOfDay())
            ->groupBy('day')
            ->orderBy('day')
            ->selectRaw('DATE(aa.completed_at) as day, AVG(aa.percentage) as avg_pct, COUNT(*) as n')
            ->get()
            ->map(fn ($r) => [
                'key'   => $r->day,
                'label' => Carbon::parse($r->day)->format('j M'),
                'value' => round((float) $r->avg_pct, 1),
                'title' => Carbon::parse($r->day)->format('D, j M Y').' — '
                           .round((float) $r->avg_pct).'% '.__('average').', '
                           .$r->n.' '.Str::plural('attempt', $r->n),
            ])->values()->all();
    }

    /**
     * Accuracy per question topic, weakest first.
     *
     * assessment_questions carries topic/difficulty/bloom metadata that nothing
     * in the app surfaces yet — this is the one metric that says *what* a
     * learner is getting wrong rather than merely how much.
     */
    private function topicWeakness(int $limit = 8): array
    {
        $rows = $this->scope->apply(
            DB::table('assessment_attempt_answers as ans')
                ->join('assessment_attempts as aa', 'aa.id', '=', 'ans.assessment_attempt_id')
                ->join('assessment_questions as q', 'q.id', '=', 'ans.assessment_question_id')
                ->join('module_assessments as ma', 'ma.id', '=', 'aa.module_assessment_id')
                ->join('students as s', 's.id', '=', 'aa.student_id')
                ->join('course_enrollments as ce', function ($j) {
                    $j->on('ce.student_id', '=', 'aa.student_id')
                        ->on('ce.course_id', '=', 'ma.course_id');
                })
                ->whereNull('s.deleted_at')
                ->whereNotNull('q.topic')
                ->where('q.topic', '!=', '')
        )
            ->groupBy('q.topic')
            ->havingRaw('COUNT(*) >= 3') // ignore topics too thin to read anything into
            ->selectRaw('q.topic, COUNT(*) as total, SUM(CASE WHEN ans.is_correct = 1 THEN 1 ELSE 0 END) as correct')
            ->get();

        $topics = $rows->map(function ($r) {
            $accuracy = $r->total > 0 ? (int) round($r->correct / $r->total * 100) : 0;

            return [
                'key'   => $r->topic,
                'label' => Str::limit($r->topic, 24),
                'value' => $accuracy,
                'title' => $r->topic.' — '.$accuracy.'% '.__('correct').' ('.$r->correct.'/'.$r->total.')',
            ];
        })->sortBy('value')->take($limit)->values()->all();

        return $topics;
    }

    // ------------------------------------------------------------- attendance

    /**
     * Class attendance.
     *
     * Scoped through class_sessions.batch_id rather than the enrollment, because
     * course_enrollments.batch_id is nullable — routing through it would quietly
     * drop every attendance row for a student enrolled without a batch.
     *
     * `rate` counts Late as attended (the learner was in the room); the raw
     * counts are returned alongside so a view can show the split.
     *
     * @return array{present:int, absent:int, late:int, total:int, rate:int, trend:array, segments:array}
     */
    public function attendance(): array
    {
        return $this->remember('attendance', function () {
            if ($this->scope->isEmpty()) {
                return $this->emptyAttendance();
            }

            $base = fn () => $this->scope->apply(
                DB::table('class_attendances as ca')
                    ->join('class_sessions as cs', 'cs.id', '=', 'ca.class_session_id')
                    ->join('students as s', 's.id', '=', 'ca.student_id')
                    ->whereNull('s.deleted_at')
                    ->whereNull('cs.deleted_at'),
                studentColumn: 'ca.student_id',
                batchColumn: 'cs.batch_id',
            );

            $counts = $base()
                ->groupBy('ca.status')
                ->selectRaw('ca.status, COUNT(*) as n')
                ->pluck('n', 'ca.status');

            $present = (int) ($counts[1] ?? 0);
            $absent  = (int) ($counts[0] ?? 0);
            $late    = (int) ($counts[2] ?? 0);
            $total   = $present + $absent + $late;

            return [
                'present'  => $present,
                'absent'   => $absent,
                'late'     => $late,
                'total'    => $total,
                'rate'     => $total > 0 ? (int) round((($present + $late) / $total) * 100) : 0,
                'trend'    => $this->attendanceTrend($base()),
                'segments' => [
                    ['label' => __('Present'), 'value' => $present],
                    ['label' => __('Late'), 'value' => $late],
                    ['label' => __('Absent'), 'value' => $absent],
                ],
            ];
        });
    }

    /** Attendance rate per session date over the trend window. */
    private function attendanceTrend(Builder $q): array
    {
        return $q->where('cs.scheduled_at', '>=', now()->subDays(self::TREND_DAYS - 1)->startOfDay())
            ->groupBy('day')
            ->orderBy('day')
            ->selectRaw(
                'DATE(cs.scheduled_at) as day, COUNT(*) as n, '
                .'SUM(CASE WHEN ca.status IN (1,2) THEN 1 ELSE 0 END) as attended'
            )
            ->get()
            ->map(function ($r) {
                $rate = $r->n > 0 ? (int) round($r->attended / $r->n * 100) : 0;

                return [
                    'key'   => $r->day,
                    'label' => Carbon::parse($r->day)->format('j M'),
                    'value' => $rate,
                    'title' => Carbon::parse($r->day)->format('D, j M Y').' — '
                               .$rate.'% '.__('attended').' ('.$r->attended.'/'.$r->n.')',
                ];
            })->values()->all();
    }

    private function emptyAttendance(): array
    {
        return [
            'present' => 0, 'absent' => 0, 'late' => 0, 'total' => 0, 'rate' => 0,
            'trend' => [],
            'segments' => [
                ['label' => __('Present'), 'value' => 0],
                ['label' => __('Late'), 'value' => 0],
                ['label' => __('Absent'), 'value' => 0],
            ],
        ];
    }
}
