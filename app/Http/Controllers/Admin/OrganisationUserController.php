<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Requests\Admin\StoreOrganisationUserRequest;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class OrganisationUserController
{
    /**
     * Show the users of the given organisation with their role and companies.
     */
    public function index(Organisation $organisation): Response
    {
        Gate::authorize('update', $organisation);

        return Inertia::render('admin/organisations/users/Index', [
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
    public function create(Organisation $organisation): Response
    {
        Gate::authorize('update', $organisation);

        return Inertia::render('admin/organisations/users/Create', [
            'organisation' => $organisation->only(['id', 'name']),
            'companies' => $organisation->companies()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Store a new user under the given organisation with the chosen role.
     *
     * Quality controllers are attached to their selected company; the
     * company selection is ignored for organisation admins.
     */
    public function store(StoreOrganisationUserRequest $request, Organisation $organisation): RedirectResponse
    {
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

        return to_route('admin.organisations.users.index', $organisation);
    }
}
