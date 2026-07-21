<?php

declare(strict_types=1);

namespace App\Http\Controllers\Organisation;

use App\Enums\Role;
use App\Http\Requests\Admin\StoreOrganisationUserRequest;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class UserController
{
    /**
     * Show the users of the admin's organisation with their role and company.
     */
    public function index(Request $request): Response
    {
        $organisation = $this->resolveOrganisation($request);

        Gate::authorize('update', $organisation);

        return Inertia::render('organisation/users/Index', [
            'organisation' => $organisation->only(['id', 'name']),
            'users' => $organisation->users()
                ->with(['roles:id,name', 'company:id,name'])
                ->latest('id')
                ->get()
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->getRoleNames()->first(),
                    'company' => $user->company?->name,
                    'created_at' => $user->created_at,
                ]),
        ]);
    }

    /**
     * Show the create user page.
     */
    public function create(Request $request): Response
    {
        $organisation = $this->resolveOrganisation($request);

        Gate::authorize('update', $organisation);

        return Inertia::render('organisation/users/Create', [
            'organisation' => $organisation->only(['id', 'name']),
            'companies' => $organisation->companies()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Store a new user under the admin's organisation with the chosen role.
     *
     * Quality controllers are attached to their selected company; the
     * company selection is ignored for organisation admins.
     */
    public function store(StoreOrganisationUserRequest $request): RedirectResponse
    {
        $organisation = $this->resolveOrganisation($request);

        Gate::authorize('update', $organisation);

        $role = $request->string('role')->value();

        User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
            'organisation_id' => $organisation->id,
            'company_id' => $role === Role::QualityController->value
                ? $request->validated('company_id')
                : null,
        ])->assignRole($role);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User created.')]);

        return to_route('organisation.users.index');
    }

    /**
     * Get the authenticated organisation admin's organisation.
     */
    private function resolveOrganisation(Request $request): Organisation
    {
        $organisation = $request->user()?->organisation;

        abort_if($organisation === null, 404);

        return $organisation;
    }
}
