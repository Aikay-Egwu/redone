<?php

namespace App\Http\Controllers\Web;

use App\Actions\Organisations\CreateOrganisationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrganisationRequest;
use App\Models\Organisation;
use App\Models\Project;
use App\Support\Reporting\ProgressRollup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Inertia transport for organisations.
 */
class OrganisationController extends Controller
{
    /**
     * List the organisations the authenticated user belongs to.
     */
    public function index(Request $request): Response
    {
        $organisations = $request->user()
            ->organisations()
            ->withCount(['members', 'projects'])
            ->get();

        return Inertia::render('Organisations/Index', [
            'organisations' => $organisations,
        ]);
    }

    /**
     * Show an organisation with its members, projects and open invitations.
     */
    public function show(Request $request, Organisation $organisation): Response
    {
        $this->authorize('view', $organisation);

        $organisation->load([
            'members:id,name,email',
            'projects' => fn ($query) => $query->withCount(['tasks', 'teams'])->orderBy('name'),
            'invitations' => fn ($query) => $query->whereNull('accepted_at'),
        ]);

        // Surface per-project management rights so the page can show the
        // edit and delete affordances only where the policy allows them.
        $projects = $organisation->projects
            ->map(fn (Project $project): array => [
                ...$project->toArray(),
                'can_manage' => $request->user()->can('update', $project),
                'progress' => ProgressRollup::forProject($project->id),
            ]);

        return Inertia::render('Organisations/Show', [
            'organisation' => [
                ...$organisation->toArray(),
                'projects' => $projects,
            ],
        ]);
    }

    /**
     * Create an organisation owned by the authenticated user.
     */
    public function store(StoreOrganisationRequest $request, CreateOrganisationAction $createOrganisation): RedirectResponse
    {
        $organisation = $createOrganisation->execute($request->user(), $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Organisation created.')]);

        return redirect()->route('organisations.show', $organisation);
    }
}
