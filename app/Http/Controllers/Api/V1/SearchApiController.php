<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\Search\GlobalSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Global search for the mobile command palette.
 */
class SearchApiController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        return response()->json(
            GlobalSearch::run($request->user(), (string) $request->query('q', '')),
        );
    }
}
