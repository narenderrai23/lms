<?php

namespace Modules\Trainer\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\View\View;
use Modules\Course\Models\Certificate;
use Modules\Course\Models\ClassSession;
use Modules\Student\Models\Student;
use Modules\Trainer\Http\Controllers\Portal\Concerns\ScopesToTrainer;

/**
 * Trainer portal home: a live-stats hub linking to the four training areas —
 * journey monitoring, theory classes, evaluation & certification.
 */
class DashboardController extends Controller
{
    use ScopesToTrainer;

    public function index(): View
    {
        $trainer   = $this->trainer();
        $trainer->loadMissing('centers');

        $centerIds = $this->centerIds($trainer);
        $batchIds  = $this->batchIds($trainer);

        $studentCount = Student::whereIn('center_id', $centerIds)->count();

        $upcomingCount = ClassSession::whereIn('batch_id', $batchIds)->upcoming()->count();

        $todaysClasses = ClassSession::with(['batch.course:id,title', 'module:id,title'])
            ->whereIn('batch_id', $batchIds)
            ->whereDate('scheduled_at', today())
            ->where('status', '!=', 0)
            ->orderBy('scheduled_at')
            ->get();

        $certificateCount = Certificate::whereHas('student', fn ($q) => $q->whereIn('center_id', $centerIds))
            ->where('status', 1)
            ->count();

        $recentCertificates = Certificate::with(['student:id,name,enrollment_number', 'course:id,title'])
            ->whereHas('student', fn ($q) => $q->whereIn('center_id', $centerIds))
            ->latest('issued_at')
            ->take(5)
            ->get();

        return view('trainer::portal.dashboard', [
            'trainer'            => $trainer,
            'batchCount'         => count($batchIds),
            'studentCount'       => $studentCount,
            'upcomingCount'      => $upcomingCount,
            'certificateCount'   => $certificateCount,
            'todaysClasses'      => $todaysClasses,
            'recentCertificates' => $recentCertificates,
        ]);
    }
}
