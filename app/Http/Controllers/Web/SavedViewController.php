<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSavedViewRequest;
use App\Models\SavedView;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * CRUD for a user's reusable task filters.
 */
class SavedViewController extends Controller
{
    public function store(StoreSavedViewRequest $request): RedirectResponse
    {
        $request->user()->savedViews()->create([
            'name' => $request->validated('name'),
            'filters' => array_filter(
                $request->validated('filters'),
                fn (mixed $value): bool => $value !== null && $value !== '',
            ),
        ]);

        return back();
    }

    public function destroy(Request $request, SavedView $savedView): RedirectResponse
    {
        abort_unless($savedView->user_id === $request->user()->id, 403);

        $savedView->delete();

        return back();
    }
}
