<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Modules\Center\Models\Center;

/**
 * Public "Our Centers" page — active centers grouped by state.
 */
class CentersController extends Controller
{
    public function index(): View
    {
        $centers = Center::query()
            ->where('status', 1)
            ->with('state')
            ->orderBy('city')
            ->orderBy('name')
            ->get();

        $groups = $centers
            ->groupBy(fn (Center $center) => $center->state?->name ?? __('Other locations'))
            ->sortKeys();

        return view('frontend.centers.index', compact('groups', 'centers'));
    }
}
