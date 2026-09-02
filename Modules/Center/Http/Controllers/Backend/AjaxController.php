<?php

namespace Modules\Center\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Modules\Center\Models\State;

class AjaxController extends Controller
{
    /**
     * Return states for a given country — used by dependent dropdown.
     * GET /admin/ajax/states-by-country/{country_id}
     */
    public function statesByCountry(int $country_id): JsonResponse
    {
        $states = State::where('country_id', $country_id)
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json($states);
    }
}
