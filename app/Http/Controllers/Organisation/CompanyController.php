<?php

declare(strict_types=1);

namespace App\Http\Controllers\Organisation;

use Inertia\Inertia;
use Inertia\Response;
use App\Models\Company;
use App\Models\Organisation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Foundation\Http\FormRequest;
use App\Http\Requests\Admin\StoreCompanyRequest;
use App\Http\Requests\Admin\UpdateCompanyRequest;

final class CompanyController
{
    /**
     * Show the companies of the admin's organisation.
     */
    public function index(Request $request): Response
    {
        $organisation = $this->resolveOrganisation($request);

        Gate::authorize('viewAny', Company::class);

        return Inertia::render('organisation/companies/Index', [
            'organisation' => $organisation->only(['id', 'name']),
            'companies' => $organisation->companies()
                ->withCount('licenses')
                ->orderBy('name')
                ->get(['id', 'name', 'color', 'created_at']),
        ]);
    }

    /**
     * Show the create company page.
     */
    public function create(Request $request): Response
    {
        $organisation = $this->resolveOrganisation($request);

        Gate::authorize('create', Company::class);

        return Inertia::render('organisation/companies/Create', [
            'organisation' => $organisation->only(['id', 'name']),
        ]);
    }

    /**
     * Store a new company under the admin's organisation.
     *
     * When submitted with `stay`, the request redirects back so inline
     * flows (e.g. the sheet on the user create page) keep their page.
     */
    public function store(StoreCompanyRequest $request): RedirectResponse
    {
        $organisation = $this->resolveOrganisation($request);

        Gate::authorize('create', Company::class);

        $company = $organisation->companies()->create($this->companyAttributes($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Company created.')]);

        if ($request->boolean('stay')) {
            Inertia::flash('createdCompanyId', $company->id);

            return back();
        }

        return to_route('organisation.companies.index');
    }

    /**
     * Show the edit company page.
     */
    public function edit(Request $request, Company $company): Response
    {
        $this->resolveOrganisation($request);

        Gate::authorize('update', $company);

        return Inertia::render('organisation/companies/Edit', [
            'company' => $company->only(['id', 'name', 'color']),
        ]);
    }

    /**
     * Update the given company.
     */
    public function update(UpdateCompanyRequest $request, Company $company): RedirectResponse
    {
        $this->resolveOrganisation($request);

        Gate::authorize('update', $company);

        $company->update($this->companyAttributes($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Company updated.')]);

        return to_route('organisation.companies.index');
    }

    /**
     * Map the validated company input to model attributes.
     *
     * @return array{name: mixed, color: mixed}
     */
    private function companyAttributes(FormRequest $request): array
    {
        return [
            'name' => $request->validated('name'),
            'color' => $request->validated('color'),
        ];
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
