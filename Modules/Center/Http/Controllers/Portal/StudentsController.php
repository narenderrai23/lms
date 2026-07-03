<?php

namespace Modules\Center\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Center portal: list the students assigned to the logged-in center only.
 *
 * The center login IS the Center model (it is its own authenticatable), so the
 * roster is simply this center's students — no cross-center data is exposed.
 */
class StudentsController extends Controller
{
    public function index(): View
    {
        $center = Auth::guard('center')->user();

        $students = $center->students()
            ->with(['courses:id,title'])
            ->orderBy('name')
            ->get();

        return view('center::portal.students.index', compact('center', 'students'));
    }
}
