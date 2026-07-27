<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use Inertia\Inertia;
use Inertia\Response;
use App\Models\Company;
use App\Models\Organisation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\Admin\StoreCompanyRequest;

final class OrganisationCompanyController
{
    /**
     * Show the companies of the given organisation.
     */
    public function index(Organisation $organisation): Response
    {
        Gate::authorize('viewAny', Company::class);

        return Inertia::render('admin/organisations/companies/Index', [
            'organisation' => $organisation->only(['id', 'name', 'color']),
            'companies' => $organisation->companies()
                ->withCount('licenses')
                ->latest('id')
                ->get(['id', 'name', 'color', 'created_at']),
        ]);
    }

    /**
     * Show the create company page.
     */
    public function create(Organisation $organisation): Response
    {
        Gate::authorize('create', Company::class);

        return Inertia::render('admin/organisations/companies/Create', [
            'organisation' => $organisation->only(['id', 'name', 'color']),
        ]);
    }

    /**
     * Store a new company under the given organisation.
     *
     * When submitted with `stay`, the request redirects back so inline
     * flows (e.g. the sheet on the user create page) keep their page.
     */
    public function store(StoreCompanyRequest $request, Organisation $organisation): RedirectResponse
    {
        Gate::authorize('create', Company::class);

        $company = $organisation->companies()->create([
            'name' => $request->validated('name'),
            'color' => $request->validated('color'),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Company created.')]);

        if ($request->boolean('stay')) {
            Inertia::flash('createdCompanyId', $company->id);

            return back();
        }

        return to_route('admin.organisations.companies.index', $organisation);
    }
}
