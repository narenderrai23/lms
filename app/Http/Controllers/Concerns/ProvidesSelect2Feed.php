<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Shared select2 AJAX feed: returns a {results, pagination} payload that the
 * front-end `.select2-ajax[data-url]` initialiser understands. Drop this trait on
 * any backend controller and expose a small action that calls select2Feed().
 */
trait ProvidesSelect2Feed
{
    /**
     * Searches $textColumn on the given query and returns paginated select2
     * results. Each option's text is $textColumn; its id is $idColumn when given
     * (relational FK), otherwise the text value itself.
     */
    protected function select2Feed($query, string $textColumn, Request $request, ?string $idColumn = null, int $perPage = 20): JsonResponse
    {
        $idColumn = $idColumn ?? $textColumn;
        $search   = trim((string) $request->get('q', ''));
        $page     = max(1, (int) $request->get('page', 1));

        if ($search !== '') {
            $query->where($textColumn, 'like', "%{$search}%");
        }

        $total = (clone $query)->count();
        $items = $query->forPage($page, $perPage)->get();

        return response()->json([
            'results' => $items->map(fn ($row) => [
                'id'   => $row->{$idColumn},
                'text' => $row->{$textColumn},
            ])->values(),
            'pagination' => ['more' => ($page * $perPage) < $total],
        ]);
    }
}
