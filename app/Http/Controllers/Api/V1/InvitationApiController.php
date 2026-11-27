<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Invitations\AcceptInvitationAction;
use App\Actions\Invitations\SendInvitationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInvitationRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Invitation endpoints for the mobile client.
 */
class InvitationApiController extends Controller
{
    /**
     * Invite an email address to an organisation, project or team.
     */
    public function store(StoreInvitationRequest $request, SendInvitationAction $sendInvitation): JsonResponse
    {
        $invitation = $sendInvitation->execute(
            $request->user(),
            $request->resolveInvitable(),
            $request->string('email')->toString(),
            $request->string('role')->toString(),
        );

        return response()->json(['data' => $invitation], 201);
    }

    /**
     * Accept an invitation using its token.
     */
    public function accept(Request $request, string $token, AcceptInvitationAction $acceptInvitation): JsonResponse
    {
        $invitation = $acceptInvitation->execute($request->user(), $token);

        return response()->json(['data' => $invitation]);
    }
}
