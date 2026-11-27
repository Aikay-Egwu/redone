<?php

namespace App\Http\Controllers\Web;

use App\Actions\Invitations\AcceptInvitationAction;
use App\Actions\Invitations\SendInvitationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInvitationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Inertia transport for the invitation flow.
 */
class InvitationController extends Controller
{
    /**
     * Invite an email address to an organisation, project or team.
     */
    public function store(StoreInvitationRequest $request, SendInvitationAction $sendInvitation): RedirectResponse
    {
        $sendInvitation->execute(
            $request->user(),
            $request->resolveInvitable(),
            $request->string('email')->toString(),
            $request->string('role')->toString(),
        );

        return back()->with('status', 'Invitation sent.');
    }

    /**
     * Accept an invitation via its signed token and land on the task board.
     */
    public function accept(Request $request, string $token, AcceptInvitationAction $acceptInvitation): RedirectResponse
    {
        $invitation = $acceptInvitation->execute($request->user(), $token);

        return redirect()
            ->route('tasks.index')
            ->with('status', 'Joined '.$invitation->invitable->name);
    }
}
