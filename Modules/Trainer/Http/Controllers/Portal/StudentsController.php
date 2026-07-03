<?php

namespace Modules\Trainer\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Student\Models\Student;
use Modules\Trainer\Http\Controllers\Portal\Concerns\ScopesToTrainer;

/**
 * Trainer portal: the students across all centers this trainer is assigned to.
 * Optionally filtered to a single center via ?center=<id>.
 */
class StudentsController extends Controller
{
    use ScopesToTrainer;

    public function index(Request $request): View
    {
        $centerIds = $this->centerIds();

        // Optional center filter — ignored if it isn't one of the trainer's centers.
        $filterCenter = (int) $request->query('center');
        if ($filterCenter && ! in_array($filterCenter, $centerIds, true)) {
            $filterCenter = 0;
        }

        $students = Student::with(['center:id,name,code', 'courses:id,title'])
            ->whereIn('center_id', $centerIds)
            ->when($filterCenter, fn ($q) => $q->where('center_id', $filterCenter))
            ->orderBy('name')
            ->get();

        $centers = $this->trainer()->centers()->orderBy('name')->get(['centers.id', 'name']);

        return view('trainer::portal.students.index', compact('students', 'centers', 'filterCenter'));
    }
}
