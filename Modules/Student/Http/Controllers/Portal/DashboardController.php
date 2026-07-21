<?php

namespace Modules\Student\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Support\Performance\PerformanceMetrics;
use App\Support\Performance\PerformanceScope;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

/**
 * The classic student dashboard.
 *
 * The view still assembles its own course cards, resume link and mind map
 * inline in Blade. This controller exists for one thing: the performance KPI
 * row, which is fed by the shared engine in App\Support\Performance so a
 * student's figures agree with what their trainer, center and admin see.
 *
 * The row's two charts (watch sparkline, progress meter) are drawn by
 * public/assets/js/lms-charts.js — see the init block at the foot of the view.
 */
class DashboardController extends Controller
{
    public function index(): View
    {
        $student = Auth::guard('student')->user();

        $metrics = PerformanceMetrics::for(
            PerformanceScope::forStudent((int) $student->getKey())
        );

        $engagement  = $metrics->engagement();
        $progress    = $metrics->progress();
        $assessments = $metrics->assessments();
        $attendance  = $metrics->attendance();

        return view('student::portal.dashboard', [
            'assessments' => $assessments,
            'attendance'  => $attendance,
            'stats'       => $this->stats($engagement, $progress, $assessments, $attendance),
        ]);
    }

    /**
     * The KPI row.
     *
     * Six single current values: three about effort (time, lessons, streak) and
     * three about outcome (progress, score, attendance). Score and attendance
     * are null-not-zero when there is nothing to report, so the tile can say
     * "no data" rather than implying a 0% result.
     */
    private function stats(array $engagement, array $progress, array $assessments, array $attendance): array
    {
        return [
            'watchSeconds' => $engagement['totalSeconds'],
            'spark'        => $engagement['spark'],
            'streak'       => $engagement['streak'],
            'avgProgress'  => $progress['avgProgress'],
            'videosDone'   => $progress['videos']['completed'],
            'videosTotal'  => $progress['videos']['total'],
            'courses'      => $progress['courses'],
            'avgScore'     => $assessments['attempts'] > 0 ? $assessments['avg'] : null,
            'attendance'   => $attendance['total'] > 0 ? $attendance['rate'] : null,
        ];
    }
}
