<?php

declare(strict_types=1);

namespace App\Http\Controllers\Company;

use Inertia\Inertia;
use Inertia\Response;
use App\Models\Company;
use App\Models\Supplier;
use Illuminate\Support\Facades\Gate;
use App\Actions\Suppliers\GetSupplierTableData;

final class SupplierController
{
    /**
     * Show the organisation and company suppliers of the company. Managed
     * elsewhere (organisation level and quality controller workflow), so the
     * organisation admin sees them read-only here.
     */
    public function index(Company $company, GetSupplierTableData $getTableData): Response
    {
        Gate::authorize('view', $company);

        $organisationSuppliers = $company->organisation()->firstOrFail()
            ->suppliers()
            ->orderBy('name')
            ->get()
            ->map(fn (Supplier $supplier): array => $getTableData->handle($supplier, 'Organisation', null, null));

        $companySuppliers = $company->suppliers()
            ->orderBy('name')
            ->get()
            ->map(fn (Supplier $supplier): array => $getTableData->handle($supplier, 'Company', null, null));

        return Inertia::render('company/suppliers/Index', [
            'company' => $company->only(['id', 'name', 'color']),
            'suppliers' => $organisationSuppliers->concat($companySuppliers)->all(),
        ]);
    }
}
