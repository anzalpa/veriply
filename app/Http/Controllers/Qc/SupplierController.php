<?php

declare(strict_types=1);

namespace App\Http\Controllers\Qc;

use Inertia\Inertia;
use Inertia\Response;
use App\Models\Company;
use App\Models\Supplier;
use App\Enums\SupplierType;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\SupplierRequest;
use App\Actions\Suppliers\CreateSupplier;
use App\Actions\Suppliers\DeleteSupplier;
use App\Actions\Suppliers\UpdateSupplier;
use App\Actions\Suppliers\GetSupplierFormData;
use App\Actions\Suppliers\GetSupplierTableData;

final class SupplierController
{
    /**
     * Show the suppliers available to the company: its organisation's
     * suppliers (read-only here) and the company's own suppliers.
     */
    public function index(Company $company, GetSupplierTableData $getTableData): Response
    {
        Gate::authorize('view', $company);

        return Inertia::render('qc/suppliers/Index', [
            'company' => $company->only(['id', 'name', 'color']),
            'suppliers' => $this->suppliersFor($company, $getTableData),
            'createUrl' => route('qc.companies.suppliers.create', $company),
        ]);
    }

    /**
     * Show the create supplier page.
     */
    public function create(Company $company): Response
    {
        Gate::authorize('view', $company);

        return Inertia::render('qc/suppliers/Create', [
            'company' => $company->only(['id', 'name', 'color']),
            'supplierTypes' => $this->supplierTypeOptions(),
        ]);
    }

    /**
     * Store a new supplier for the company.
     */
    public function store(SupplierRequest $request, Company $company, CreateSupplier $createSupplier): RedirectResponse
    {
        Gate::authorize('view', $company);

        $createSupplier->handle($company, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Supplier created.')]);

        return to_route('qc.companies.suppliers.index', $company);
    }

    /**
     * Show the edit supplier page.
     */
    public function edit(Company $company, Supplier $supplier, GetSupplierFormData $getFormData): Response
    {
        Gate::authorize('view', $company);
        $this->authorizeCompanySupplier($company, $supplier);

        return Inertia::render('qc/suppliers/Edit', [
            'company' => $company->only(['id', 'name', 'color']),
            'supplier' => $getFormData->handle($supplier),
            'supplierTypes' => $this->supplierTypeOptions(),
        ]);
    }

    /**
     * Update the given company supplier.
     */
    public function update(SupplierRequest $request, Company $company, Supplier $supplier, UpdateSupplier $updateSupplier): RedirectResponse
    {
        Gate::authorize('view', $company);
        $this->authorizeCompanySupplier($company, $supplier);

        $updateSupplier->handle($supplier, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Supplier updated.')]);

        return to_route('qc.companies.suppliers.index', $company);
    }

    /**
     * Delete the given company supplier.
     */
    public function destroy(Company $company, Supplier $supplier, DeleteSupplier $deleteSupplier): RedirectResponse
    {
        Gate::authorize('view', $company);
        $this->authorizeCompanySupplier($company, $supplier);

        $deleteSupplier->handle($supplier);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Supplier deleted.')]);

        return to_route('qc.companies.suppliers.index', $company);
    }

    /**
     * The organisation and company suppliers visible to the company, with
     * per-row edit/delete URLs only for the company's own suppliers.
     *
     * @return array<int, array<string, mixed>>
     */
    private function suppliersFor(Company $company, GetSupplierTableData $getTableData): array
    {
        $organisationSuppliers = $company->organisation()->firstOrFail()
            ->suppliers()
            ->orderBy('name')
            ->get()
            ->map(fn (Supplier $supplier): array => $getTableData->handle(
                $supplier,
                'Organisation',
                null,
                null,
            ));

        $companySuppliers = $company->suppliers()
            ->orderBy('name')
            ->get()
            ->map(fn (Supplier $supplier): array => $getTableData->handle(
                $supplier,
                'Company',
                route('qc.companies.suppliers.edit', [$company, $supplier]),
                route('qc.companies.suppliers.destroy', [$company, $supplier]),
            ));

        return $organisationSuppliers->concat($companySuppliers)->values()->all();
    }

    /**
     * Ensure the supplier is one of the company's own suppliers.
     */
    private function authorizeCompanySupplier(Company $company, Supplier $supplier): void
    {
        abort_unless(
            $supplier->owner_type === $company->getMorphClass()
                && $supplier->owner_id === $company->id,
            404,
        );
    }

    /**
     * Get supplier type options for the form.
     *
     * @return array<int, array{value: string, label: string}>
     */
    private function supplierTypeOptions(): array
    {
        return collect(SupplierType::cases())
            ->map(fn (SupplierType $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
            ])
            ->values()
            ->all();
    }
}
