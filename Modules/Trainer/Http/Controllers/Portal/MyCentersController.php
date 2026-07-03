<?php

namespace Modules\Trainer\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\View\View;
use Modules\Course\Models\Batch;
use Modules\Trainer\Http\Controllers\Portal\Concerns\ScopesToTrainer;

/**
 * Trainer portal: the centers this trainer is assigned to, with per-center stats.
 */
class MyCentersController extends Controller
{
    use ScopesToTrainer;

    public function index(): View
    {
        $trainer = $this->trainer();

        $centers = $trainer->centers()
            ->with(['state:id,name'])
            ->withCount(['students', 'trainers'])
            ->orderBy('name')
            ->get();

        // Batch counts per center in one query (avoids N+1).
        $batchCounts = Batch::whereIn('center_id', $centers->pluck('id'))
            ->selectRaw('center_id, count(*) as aggregate')
            ->groupBy('center_id')
            ->pluck('aggregate', 'center_id');

        $centers->each(function ($center) use ($batchCounts) {
            $center->batches_count = (int) ($batchCounts[$center->id] ?? 0);
        });

        return view('trainer::portal.centers.index', compact('trainer', 'centers'));
    }
}
