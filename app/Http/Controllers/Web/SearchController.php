<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Support\Search\GlobalSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * JSON search results for the command palette.
 */
class SearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        return response()->json(
            GlobalSearch::run($request->user(), (string) $request->query('q', '')),
        );
    }
}
