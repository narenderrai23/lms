<?php

namespace Modules\Student\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Support\Performance\PerformanceMetrics;
use App\Support\Performance\PerformanceScope;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

/**
 * Student dashboard, version 2 — chart-led performance view.
 *
 * Unlike v1 (which does all of its querying inline in the Blade `@php` block),
 * every figure here is assembled before the view and handed over as plain
 * arrays. The view renders markup and mounts charts; it runs no queries.
 *
 * The aggregation itself lives in App\Support\Performance\PerformanceMetrics,
 * shared with the trainer, center and admin dashboards — this controller only
 * chooses the audience (the student themselves). The KPI tile row lives on the
 * classic dashboard; this page is the chart detail behind it.
 *
 * Charts are drawn by public/assets/js/lms-charts.js on top of the d3 already
 * loaded by the portal layout — no build step, no new npm dependency.
 */
class DashboardV2Controller extends Controller
{
    public function index(): View
    {
        $student = Auth::guard('student')->user();

        $metrics = PerformanceMetrics::for(
            PerformanceScope::forStudent((int) $student->getKey())
        );

        return view('student::portal.dashboard-v2', [
            'engagement'  => $metrics->engagement(),
            'progress'    => $metrics->progress(),
            'assessments' => $metrics->assessments(),
            'attendance'  => $metrics->attendance(),
        ]);
    }
}
