<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseEnrollment;
use Modules\Student\Models\Student;
use Modules\Trainer\Models\Trainer;

class BackendController extends Controller
{
    /**
     * Show the admin dashboard with live counts and recent activity.
     *
     * Every figure is guarded by class_exists so the dashboard keeps rendering
     * even if a module is removed (modules come and go in this codebase).
     */
    public function index(): View
    {
        return view('backend.index', [
            'stats'             => $this->stats(),
            'enrollmentStatus'  => $this->enrollmentStatusBreakdown(),
            'recentEnrollments' => $this->recentEnrollments(),
            'recentStudents'    => $this->recentStudents(),
        ]);
    }

    /**
     * Headline counts for the stat cards.
     *
     * @return array<string, mixed>
     */
    protected function stats(): array
    {
        $newThisMonth = fn (string $model): int => $model::where('created_at', '>=', Carbon::now()->startOfMonth())->count();

        $students = class_exists(Student::class)
            ? ['total' => Student::count(), 'active' => Student::where('status', 1)->count(), 'new' => $newThisMonth(Student::class)]
            : null;

        $trainers = class_exists(Trainer::class)
            ? ['total' => Trainer::count(), 'new' => $newThisMonth(Trainer::class)]
            : null;

        $courses = class_exists(Course::class)
            ? ['total' => Course::count(), 'published' => Course::where('status', 1)->count()]
            : null;

        $enrollments = class_exists(CourseEnrollment::class)
            ? ['total' => CourseEnrollment::count(), 'active' => CourseEnrollment::where('status', 1)->count(), 'new' => $newThisMonth(CourseEnrollment::class)]
            : null;

        return [
            'students'    => $students,
            'trainers'    => $trainers,
            'courses'     => $courses,
            'enrollments' => $enrollments,
            'users'       => ['total' => User::count()],
        ];
    }

    /**
     * Enrollment counts grouped by status, labelled for display.
     *
     * @return array<int, array{label: string, count: int, color: string}>
     */
    protected function enrollmentStatusBreakdown(): array
    {
        if (! class_exists(CourseEnrollment::class)) {
            return [];
        }

        $colors = [1 => 'success', 0 => 'secondary', 2 => 'warning', 3 => 'info'];

        $counts = CourseEnrollment::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $rows = [];
        foreach (CourseEnrollment::statuses() as $code => $label) {
            $rows[] = [
                'label' => $label,
                'count' => (int) ($counts[$code] ?? 0),
                'color' => $colors[$code] ?? 'secondary',
            ];
        }

        return $rows;
    }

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

        return Student::latest()->limit(8)->get();
    }
}
