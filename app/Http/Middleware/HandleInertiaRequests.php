<?php

namespace App\Http\Middleware;

use App\Models\Project;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            // Lazy closure: only resolved when the prop is actually included,
            // so partial reloads that ask for a single page prop never query it.
            'commandPalette' => $user === null ? null : fn (): array => [
                'projects' => Project::query()
                    ->visibleTo($user)
                    ->with('organisation:id,name')
                    ->orderBy('name')
                    ->limit(50)
                    ->get(['id', 'name', 'organisation_id']),
                'organisations' => $user->organisations()
                    ->orderBy('name')
                    ->limit(50)
                    ->get(['organisations.id', 'organisations.name']),
            ],
        ];
    }
}
