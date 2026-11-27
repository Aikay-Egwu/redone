<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSavedViewRequest;
use App\Models\SavedView;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Saved filter sets for the mobile client.
 */
class SavedViewApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $request->user()->savedViews()->latest()->get(),
        ]);
    }

    public function store(StoreSavedViewRequest $request): JsonResponse
    {
        $view = $request->user()->savedViews()->create([
            'name' => $request->validated('name'),
            'filters' => array_filter(
                $request->validated('filters'),
                fn (mixed $value): bool => $value !== null && $value !== '',
            ),
        ]);

        return response()->json(['data' => $view], 201);
    }

    public function destroy(Request $request, SavedView $savedView): Response
    {
        abort_unless($savedView->user_id === $request->user()->id, 403);

        $savedView->delete();

        return response()->noContent();
    }
}
