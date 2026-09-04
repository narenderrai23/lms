<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Performance\PerformanceMetrics;
use App\Support\Performance\PerformanceScope;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Modules\Center\Models\Center;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseContent;
use Modules\Course\Models\CourseEnrollment;
use Modules\Course\Models\CourseModule;
use Modules\Student\Models\Student;
use Modules\Trainer\Models\Trainer;

class BackendController extends Controller
{
    /** Length of the rolling window every KPI tile reports on. */
    private const WINDOW_DAYS = 30;

    /** Months in the enrollment growth column chart. */
    private const GROWTH_MONTHS = 12;

    /**
     * Show the admin dashboard.
     *
     * Two sources feed this page. Learner-behaviour figures (watch activity,
     * course progress, assessments, attendance) come from the shared engine at
     * {@see PerformanceMetrics}, asked for the platform-wide admin scope — the
     * same aggregation the student, trainer and center dashboards use, so the
     * four panels can never disagree about what a number means. Everything else
     * is operational: how the platform is growing, what the catalogue holds, and
     * what an administrator should go and fix.
     *
     * Every figure is guarded by class_exists so the dashboard keeps rendering
     * even if a module is removed (modules come and go in this codebase).
     */
    public function index(): View
    {
        $metrics = class_exists(CourseEnrollment::class)
            ? PerformanceMetrics::for(PerformanceScope::forAdmin())
            : null;

        $engagement = $metrics?->engagement();
        $progress = $metrics?->progress();

        return view('backend.index', [
            'kpis' => $this->kpis($engagement),
            'inventory' => $this->inventory(),
            'growth' => $this->enrollmentGrowth(),
            'enrollmentStatus' => $this->enrollmentStatusBreakdown(),
            'activity' => $this->activity($engagement),
            'attention' => $this->attention(),
            'progress' => $progress,
            'library' => $this->library(),
            'assessments' => $metrics?->assessments(),
            'attendance' => $metrics?->attendance(),
            'recentEnrollments' => $this->recentEnrollments(),
            'recentStudents' => $this->recentStudents(),
        ]);
    }

    // ------------------------------------------------------------------ tiles

    /**
     * The four headline tiles.
     *
     * Each one answers the same question — "how did the last 30 days go?" — so
     * they share a shape: a value for the window, the previous window's change,
     * and a daily sparkline. Mixing an all-time total into one of them would
     * make the row's deltas mean two different things.
     *
     * @param  array<string,mixed>|null  $engagement
     * @return array<int, array<string,mixed>>
     */
    protected function kpis(?array $engagement): array
    {
        $tiles = [];

        if (class_exists(Student::class)) {
            $series = $this->dailyCounts('students', 'created_at', fn ($q) => $q->whereNull('deleted_at'));
            $tiles[] = $this->tile(
                label: __('New students'),
                icon: 'ti ti-user-plus',
                series: $series,
                caption: __(':n on the platform', ['n' => number_format(Student::count())]),
                route: 'backend.students.index',
            );
        }

        if (class_exists(CourseEnrollment::class)) {
            $series = $this->dailyCounts('course_enrollments', 'created_at');
            $tiles[] = $this->tile(
                label: __('New enrollments'),
                icon: 'ti ti-clipboard-check',
                series: $series,
                caption: __(':n in total', ['n' => number_format(CourseEnrollment::count())]),
                route: 'backend.enrollments.index',
            );
        }

        if ($engagement !== null) {
            // The engine already holds 12 weeks of daily watch seconds, so both
            // windows come out of that array rather than a second query.
            $seconds = collect($engagement['calendar'])->pluck('value', 'date')->all();
            $tiles[] = $this->tile(
                label: __('Watch time'),
                icon: 'ti ti-player-play',
                series: $this->tail($seconds),
                caption: __(':n of the last 30 days had activity', ['n' => $engagement['activeDays']]),
                route: 'backend.journey.index',
                display: fn (int $v): string => $this->duration($v),
                spark: fn (int $v): int => (int) round($v / 60),
            );
        }

        if (class_exists(CourseEnrollment::class)) {
            $series = $this->dailyCounts('content_views', 'completed_at');
            $tiles[] = $this->tile(
                label: __('Lessons completed'),
                icon: 'ti ti-circle-check',
                series: $series,
                caption: __(':n all time', ['n' => number_format(DB::table('content_views')->whereNotNull('completed_at')->count())]),
                route: 'backend.reports.course-completion',
            );
        }

        return $tiles;
    }

    /**
     * Assemble one tile from a 2× window of daily values.
     *
     * @param  array<string,int>  $series  Y-m-d => value, oldest first, 2 × WINDOW_DAYS long
     * @param  (Closure(int):string)|null  $display  Formats the headline number
     * @param  (Closure(int):int)|null  $spark  Maps a daily value onto the sparkline's unit
     * @return array<string,mixed>
     */
    protected function tile(
        string $label,
        string $icon,
        array $series,
        string $caption,
        string $route,
        ?Closure $display = null,
        ?Closure $spark = null,
    ): array {
        $values = array_values($series);
        $current = array_slice($values, -self::WINDOW_DAYS);
        $previous = array_slice($values, 0, max(0, count($values) - self::WINDOW_DAYS));

        $now = (int) array_sum($current);
        $then = (int) array_sum($previous);

        return [
            'label' => $label,
            'icon' => $icon,
            'value' => $display ? $display($now) : number_format($now),
            'caption' => $caption,
            // No baseline means no percentage: "+100%" from zero is noise, so a
            // first-ever window reports the raw figure and no delta.
            'delta' => $then > 0 ? (int) round((($now - $then) / $then) * 100) : null,
            'spark' => array_map($spark ?? static fn (int $v): int => $v, $current),
            'route' => $this->link($route),
        ];
    }

    /**
     * Daily counts for the two windows the tiles compare, zero-filled so the
     * sparkline has one point per day whether or not anything happened.
     *
     * @param  (Closure(Builder):mixed)|null  $constrain
     * @return array<string,int>
     */
    protected function dailyCounts(string $table, string $column, ?Closure $constrain = null): array
    {
        $today = Carbon::today();
        $from = $today->copy()->subDays((self::WINDOW_DAYS * 2) - 1);

        $days = [];
        for ($d = $from->copy(); $d->lte($today); $d->addDay()) {
            $days[$d->toDateString()] = 0;
        }

        $query = DB::table($table)->where($column, '>=', $from);
        if ($constrain !== null) {
            $constrain($query);
        }

        $rows = $query->groupBy('day')
            ->selectRaw("DATE({$column}) as day, COUNT(*) as n")
            ->pluck('n', 'day');

        foreach ($rows as $day => $n) {
            if (array_key_exists($day, $days)) {
                $days[$day] = (int) $n;
            }
        }

        return $days;
    }

    /**
     * The last two windows of an already-daily series (the engine's calendar
     * runs 12 weeks, of which the tiles only compare the most recent 60 days).
     *
     * @param  array<string,int>  $series
     * @return array<string,int>
     */
    protected function tail(array $series): array
    {
        return array_slice($series, -(self::WINDOW_DAYS * 2), null, true);
    }

    // ------------------------------------------------------------- operations

    /**
     * What the platform is made of — a linked strip under the tiles, so the
     * catalogue's size is visible without spending a whole card on it.
     *
     * @return array<int, array<string,mixed>>
     */
    protected function inventory(): array
    {
        $items = [];

        $add = function (string $label, string $icon, int $value, ?string $route, ?string $note = null) use (&$items) {
            $items[] = [
                'label' => $label,
                'icon' => $icon,
                'value' => number_format($value),
                'note' => $note,
                'route' => $this->link($route),
            ];
        };

        if (class_exists(Course::class)) {
            $published = Course::where('status', 1)->count();
            $add(__('Courses'), 'ti ti-book', Course::count(), 'backend.courses.index',
                __(':n published', ['n' => $published]));
        }

        if (class_exists(CourseModule::class)) {
            $add(__('Modules'), 'ti ti-list-check', CourseModule::count(), 'backend.courses.modules.index');
        }

        if (class_exists(CourseContent::class)) {
            $add(__('Lessons'), 'ti ti-file-stack', CourseContent::count(), 'backend.reports.content-coverage');
        }

        if (class_exists(Trainer::class)) {
            $add(__('Trainers'), 'ti ti-presentation', Trainer::count(), 'backend.trainers.index');
        }

        if (class_exists(Center::class)) {
            $add(__('Centers'), 'ti ti-building', Center::count(), 'backend.centers.index');
        }

        $add(__('Admin users'), 'ti ti-shield-check', User::count(), 'backend.users.index');

        return $items;
    }

    /**
     * Things an administrator should go and fix, worst first.
     *
     * Only non-zero rows are returned — an empty list is a clean platform, and
     * the view says so rather than printing six zeroes.
     *
     * @return array<int, array<string,mixed>>
     */
    protected function attention(): array
    {
        $rows = [];

        $add = function (string $label, int $count, string $icon, string $tone, ?string $route) use (&$rows) {
            if ($count > 0) {
                $rows[] = [
                    'label' => $label,
                    'count' => $count,
                    'icon' => $icon,
                    'tone' => $tone,
                    'route' => $this->link($route),
                ];
            }
        };

        if (class_exists(Course::class)) {
            $add(__('Courses not published'), Course::where('status', '!=', 1)->count(),
                'ti ti-eye-off', 'warning', 'backend.courses.index');

            $add(__('Courses with no modules'), Course::doesntHave('modules')->count(),
                'ti ti-folder-off', 'warning', 'backend.courses.index');
        }

        if (class_exists(CourseModule::class)) {
            $add(__('Modules with no lessons'), CourseModule::doesntHave('contents')->count(),
                'ti ti-file-off', 'warning', 'backend.courses.modules.index');
        }

        if (class_exists(CourseContent::class)) {
            // PDF rasterisation runs on the queue and needs imagick + ghostscript
            // on the host, so a stuck backlog here usually means a dead worker
            // rather than a bad upload — worth surfacing separately.
            $add(__('PDF conversions failed'), CourseContent::where('pages_status', 'failed')->count(),
                'ti ti-alert-triangle', 'danger', 'backend.reports.content-coverage');

            $add(__('PDF conversions queued'), CourseContent::whereIn('pages_status', ['pending', 'processing'])->count(),
                'ti ti-clock', 'info', 'backend.reports.content-coverage');
        }

        if (class_exists(CourseEnrollment::class)) {
            $add(__('Enrollments awaiting approval'), CourseEnrollment::where('status', 2)->count(),
                'ti ti-hourglass', 'warning', 'backend.enrollments.index');
        }

        if (class_exists(Student::class)) {
            $add(__('Students with no enrollment'), Student::doesntHave('enrollments')->count(),
                'ti ti-user-question', 'info', 'backend.students.index');

            $add(__('Students never signed in'), Student::whereNull('last_login')->count(),
                'ti ti-user-off', 'info', 'backend.students.index');
        }

        usort($rows, function ($a, $b) {
            $rank = ['danger' => 0, 'warning' => 1, 'info' => 2];

            return [$rank[$a['tone']], -$a['count']] <=> [$rank[$b['tone']], -$b['count']];
        });

        return $rows;
    }

    // ----------------------------------------------------------------- charts

    /**
     * Enrollments per month for the growth column chart.
     *
     * Grouped in SQL on a formatted month key so the cost is one row per month
     * rather than one per enrollment.
     *
     * @return array{points: array<int, array<string,mixed>>, total: int, delta: int|null}
     */
    protected function enrollmentGrowth(): array
    {
        if (! class_exists(CourseEnrollment::class)) {
            return ['points' => [], 'total' => 0, 'delta' => null];
        }

        $start = Carbon::today()->startOfMonth()->subMonths(self::GROWTH_MONTHS - 1);

        $months = [];
        for ($m = $start->copy(); $m->lte(Carbon::today()); $m->addMonth()) {
            $months[$m->format('Y-m')] = 0;
        }

        // Grouped by day, not by a formatted month: DATE() is the one date
        // function PerformanceMetrics commits to across drivers, and 12 months
        // of days is a few hundred rows to fold.
        $rows = DB::table('course_enrollments')
            ->where('created_at', '>=', $start)
            ->groupBy('day')
            ->selectRaw('DATE(created_at) as day, COUNT(*) as n')
            ->pluck('n', 'day');

        foreach ($rows as $day => $n) {
            $month = substr((string) $day, 0, 7);
            if (array_key_exists($month, $months)) {
                $months[$month] += (int) $n;
            }
        }

        $points = [];
        foreach ($months as $month => $n) {
            $date = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
            $points[] = [
                'key' => $month,
                'label' => $date->format('M'),
                'value' => $n,
                'title' => $date->format('F Y'),
            ];
        }

        $values = array_values($months);
        $last = (int) end($values);
        $prev = count($values) > 1 ? (int) $values[count($values) - 2] : 0;

        return [
            'points' => $points,
            'total' => (int) array_sum($values),
            'delta' => $prev > 0 ? (int) round((($last - $prev) / $prev) * 100) : null,
        ];
    }

    /**
     * Enrollment counts by status, shaped both as stack segments and as legend
     * rows so the card can show the bar and the numbers from one source.
     *
     * @return array{segments: array<int, array<string,mixed>>, rows: array<int, array<string,mixed>>, total: int}
     */
    protected function enrollmentStatusBreakdown(): array
    {
        if (! class_exists(CourseEnrollment::class)) {
            return ['segments' => [], 'rows' => [], 'total' => 0];
        }

        $tones = [1 => 'success', 0 => 'secondary', 2 => 'warning', 3 => 'info'];

        $counts = CourseEnrollment::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $total = (int) $counts->sum();
        $rows = [];
        $segments = [];

        foreach (CourseEnrollment::statuses() as $code => $label) {
            $count = (int) ($counts[$code] ?? 0);

            $rows[] = [
                'label' => __($label),
                'count' => $count,
                'percent' => $total > 0 ? (int) round($count / $total * 100) : 0,
                'tone' => $tones[$code] ?? 'secondary',
            ];

            $segments[] = ['label' => __($label), 'value' => $count];
        }

        return ['segments' => $segments, 'rows' => $rows, 'total' => $total];
    }

    /**
     * The 12-week watch-activity calendar plus the headline it is read against.
     *
     * @param  array<string,mixed>|null  $engagement
     * @return array<string,mixed>
     */
    protected function activity(?array $engagement): array
    {
        if ($engagement === null) {
            return ['calendar' => [], 'weekday' => [], 'totalSeconds' => 0, 'activeDays' => 0];
        }

        return [
            'calendar' => $engagement['calendar'],
            'weekday' => $engagement['weekday'],
            'totalSeconds' => $engagement['totalSeconds'],
            'activeDays' => $engagement['activeDays'],
        ];
    }

    /**
     * What the content library is made of: lessons by media type, and modules
     * by kind. Two grouped queries, no per-course fan-out — the old per-course
     * table grew a row per course and stopped being readable past a dozen.
     *
     * @return array{types: array<int, array<string,mixed>>, kinds: array<int, array<string,mixed>>, total: int}
     */
    protected function library(): array
    {
        $empty = ['types' => [], 'kinds' => [], 'total' => 0];

        if (! class_exists(CourseContent::class) || ! class_exists(CourseModule::class)) {
            return $empty;
        }

        $labels = [
            'video' => __('Video'),
            'pdf' => __('PDF'),
            'ppt' => __('Slides'),
            'mindmap' => __('Mind map'),
            'reel' => __('Reel'),
            'faq' => __('FAQ'),
        ];

        $types = CourseContent::query()
            ->selectRaw('type, COUNT(*) as aggregate')
            ->groupBy('type')
            ->orderByDesc('aggregate')
            ->get()
            ->map(fn ($row) => [
                'key' => $row->type,
                'label' => $labels[$row->type] ?? Str::headline((string) $row->type),
                'value' => (int) $row->aggregate,
            ])->all();

        $kindLabels = [
            'theory' => __('course::text.kind_theory'),
            'practical' => __('course::text.kind_practical'),
            'live' => __('course::text.kind_live'),
            'assessment' => __('course::text.kind_assessment'),
        ];

        $kindCounts = CourseModule::query()
            ->selectRaw('kind, COUNT(*) as aggregate')
            ->groupBy('kind')
            ->pluck('aggregate', 'kind');

        $kinds = [];
        foreach ($kindLabels as $kind => $label) {
            $kinds[] = ['key' => $kind, 'label' => $label, 'value' => (int) ($kindCounts[$kind] ?? 0)];
        }

        return [
            'types' => $types,
            'kinds' => $kinds,
            'total' => (int) array_sum(array_column($types, 'value')),
        ];
    }

    // ------------------------------------------------------------------ lists

    /**
     * Most recent enrollments with student + course eager-loaded.
     */
    protected function recentEnrollments()
    {
        if (! class_exists(CourseEnrollment::class)) {
            return collect();
        }

        return CourseEnrollment::with(['student', 'course'])
            ->latest()
            ->limit(8)
            ->get();
    }

    /**
     * Most recently registered students.
     */
    protected function recentStudents()
    {
        if (! class_exists(Student::class)) {
            return collect();
        }

        return Student::latest()->limit(6)->get();
    }

    /**
     * A route's URL, or null when that route is not registered — every link on
     * this page is optional, because the module that owns it may be disabled.
     */
    protected function link(?string $name): ?string
    {
        return ($name !== null && Route::has($name)) ? route($name) : null;
    }

    /**
     * Seconds as a compact "4h 12m" / "35m" string for the tiles.
     */
    protected function duration(int $seconds): string
    {
        if ($seconds <= 0) {
            return '0m';
        }

        $minutes = (int) round($seconds / 60);

        return $minutes < 60
            ? $minutes.'m'
            : intdiv($minutes, 60).'h '.($minutes % 60).'m';
    }
}
