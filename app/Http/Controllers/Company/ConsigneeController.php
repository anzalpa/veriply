<?php

declare(strict_types=1);

namespace App\Http\Controllers\Company;

use Inertia\Inertia;
use Inertia\Response;
use App\Models\Company;
use App\Models\Consignee;
use App\Concerns\ManagesConsignees;
use Illuminate\Support\Facades\Gate;

final class ConsigneeController
{
    use ManagesConsignees;

    /**
     * Show the organisation and company consignees of the company. Managed
     * elsewhere (organisation level and quality controller workflow), so the
     * organisation admin sees them read-only here.
     */
    public function index(Company $company): Response
    {
        Gate::authorize('view', $company);

        $organisationConsignees = $company->organisation()->firstOrFail()
            ->consignees()
            ->with(['state:id,name', 'district:id,name'])
            ->orderBy('name')
            ->get()
            ->map(fn (Consignee $consignee): array => $this->consigneeRow($consignee, 'Organisation', null, null));

        $companyConsignees = $company->consignees()
            ->with(['state:id,name', 'district:id,name'])
            ->orderBy('name')
            ->get()
            ->map(fn (Consignee $consignee): array => $this->consigneeRow($consignee, 'Company', null, null));

        return Inertia::render('company/consignees/Index', [
            'company' => $company->only(['id', 'name', 'color']),
            'consignees' => $organisationConsignees->concat($companyConsignees)->all(),
        ]);
    }
}
