<?php

declare(strict_types=1);

namespace App\Http\Controllers\Qc;

use App\Concerns\ManagesConsignees;
use App\Http\Requests\ConsigneeRequest;
use App\Models\Company;
use App\Models\Consignee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class ConsigneeController
{
    use ManagesConsignees;

    /**
     * Show the consignees available to the company: its organisation's
     * consignees (read-only here) and the company's own consignees.
     */
    public function index(Company $company): Response
    {
        Gate::authorize('view', $company);

        return Inertia::render('qc/consignees/Index', [
            'company' => $company->only(['id', 'name']),
            'consignees' => $this->consigneesFor($company),
            'createUrl' => route('qc.companies.consignees.create', $company),
        ]);
    }

    /**
     * Show the create consignee page.
     */
    public function create(Company $company): Response
    {
        Gate::authorize('view', $company);

        return Inertia::render('qc/consignees/Create', [
            'company' => $company->only(['id', 'name']),
            ...$this->locationOptions(),
        ]);
    }

    /**
     * Store a new consignee for the company.
     */
    public function store(ConsigneeRequest $request, Company $company): RedirectResponse
    {
        Gate::authorize('view', $company);

        $company->consignees()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Consignee created.')]);

        return to_route('qc.companies.consignees.index', $company);
    }

    /**
     * Show the edit consignee page.
     */
    public function edit(Company $company, Consignee $consignee): Response
    {
        Gate::authorize('view', $company);
        $this->authorizeCompanyConsignee($company, $consignee);

        return Inertia::render('qc/consignees/Edit', [
            'company' => $company->only(['id', 'name']),
            'consignee' => $this->consigneeFormData($consignee),
            ...$this->locationOptions(),
        ]);
    }

    /**
     * Update the given company consignee.
     */
    public function update(ConsigneeRequest $request, Company $company, Consignee $consignee): RedirectResponse
    {
        Gate::authorize('view', $company);
        $this->authorizeCompanyConsignee($company, $consignee);

        $consignee->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Consignee updated.')]);

        return to_route('qc.companies.consignees.index', $company);
    }

    /**
     * Delete the given company consignee.
     */
    public function destroy(Company $company, Consignee $consignee): RedirectResponse
    {
        Gate::authorize('view', $company);
        $this->authorizeCompanyConsignee($company, $consignee);

        $consignee->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Consignee deleted.')]);

        return to_route('qc.companies.consignees.index', $company);
    }

    /**
     * The organisation and company consignees visible to the company, with
     * per-row edit/delete URLs only for the company's own consignees.
     *
     * @return array<int, array<string, mixed>>
     */
    private function consigneesFor(Company $company): array
    {
        $organisationConsignees = $company->organisation()->firstOrFail()
            ->consignees()
            ->with(['state:id,name', 'district:id,name'])
            ->orderBy('name')
            ->get()
            ->map(fn (Consignee $consignee): array => $this->consigneeRow(
                $consignee,
                'Organisation',
                null,
                null,
            ));

        $companyConsignees = $company->consignees()
            ->with(['state:id,name', 'district:id,name'])
            ->orderBy('name')
            ->get()
            ->map(fn (Consignee $consignee): array => $this->consigneeRow(
                $consignee,
                'Company',
                route('qc.companies.consignees.edit', [$company, $consignee]),
                route('qc.companies.consignees.destroy', [$company, $consignee]),
            ));

        return $organisationConsignees->concat($companyConsignees)->values()->all();
    }

    /**
     * Ensure the consignee is one of the company's own consignees.
     */
    private function authorizeCompanyConsignee(Company $company, Consignee $consignee): void
    {
        abort_unless(
            $consignee->owner_type === $company->getMorphClass()
                && $consignee->owner_id === $company->id,
            404,
        );
    }
}
