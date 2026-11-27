<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Organisations\CreateOrganisationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrganisationRequest;
use App\Models\Organisation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Organisation endpoints for the mobile client.
 */
class OrganisationApiController extends Controller
{
    /**
     * List the organisations the authenticated user belongs to.
     */
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $request->user()->organisations()->withCount(['members', 'projects'])->get(),
        ]);
    }

    /**
     * Create an organisation owned by the authenticated user.
     */
    public function store(StoreOrganisationRequest $request, CreateOrganisationAction $createOrganisation): JsonResponse
    {
        $organisation = $createOrganisation->execute($request->user(), $request->validated());

        return response()->json(['data' => $organisation], 201);
    }

    /**
     * Show an organisation with its members and projects.
     */
    public function show(Request $request, Organisation $organisation): JsonResponse
    {
        $this->authorize('view', $organisation);

        return response()->json([
            'data' => $organisation->load(['members:id,name,email', 'projects']),
        ]);
    }
}
