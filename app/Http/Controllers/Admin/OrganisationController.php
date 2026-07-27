<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Requests\Admin\StoreOrganisationRequest;
use App\Http\Requests\Admin\UpdateOrganisationRequest;
use App\Models\Organisation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class OrganisationController
{
    /**
     * Show the organisations overview page.
     */
    public function index(): Response
    {
        Gate::authorize('viewAny', Organisation::class);

        return Inertia::render('admin/organisations/Index', [
            'organisations' => Organisation::query()
                ->withCount([
                    'companies',
                    'users as admins_count' => fn (Builder $query): Builder => $query->whereHas(
                        'roles',
                        fn (Builder $roleQuery): Builder => $roleQuery->where('name', Role::OrganisationAdmin->value),
                    ),
                ])
                ->latest('id')
                ->get(['id', 'name', 'color', 'created_at']),
        ]);
    }

    /**
     * Show the create organisation page.
     */
    public function create(): Response
    {
        Gate::authorize('create', Organisation::class);

        return Inertia::render('admin/organisations/Create');
    }

    /**
     * Store a new organisation.
     */
    public function store(StoreOrganisationRequest $request): RedirectResponse
    {
        Gate::authorize('create', Organisation::class);

        Organisation::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Organisation created.')]);

        return to_route('admin.organisations.index');
    }

    /**
     * Show the organisation detail page (general view).
     */
    public function show(Organisation $organisation): Response
    {
        Gate::authorize('view', $organisation);

        return Inertia::render('admin/organisations/Show', [
            'organisation' => $organisation->only(['id', 'name', 'color', 'created_at', 'updated_at']),
        ]);
    }

    /**
     * Show the edit organisation page.
     */
    public function edit(Organisation $organisation): Response
    {
        Gate::authorize('update', $organisation);

        return Inertia::render('admin/organisations/Edit', [
            'organisation' => $organisation->only(['id', 'name', 'color']),
        ]);
    }

    /**
     * Update the given organisation.
     */
    public function update(UpdateOrganisationRequest $request, Organisation $organisation): RedirectResponse
    {
        Gate::authorize('update', $organisation);

        $organisation->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Organisation updated.')]);

        return to_route('admin.organisations.index');
    }

    /**
     * Delete the given organisation.
     */
    public function destroy(Organisation $organisation): RedirectResponse
    {
        Gate::authorize('delete', $organisation);

        $organisation->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Organisation deleted.')]);

        return to_route('admin.organisations.index');
    }
}
