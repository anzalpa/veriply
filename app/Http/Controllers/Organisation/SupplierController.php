<?php

declare(strict_types=1);

namespace App\Http\Controllers\Organisation;

use App\Actions\Suppliers\CreateSupplier;
use App\Actions\Suppliers\DeleteSupplier;
use App\Actions\Suppliers\GetSupplierFormData;
use App\Actions\Suppliers\GetSupplierTableData;
use App\Actions\Suppliers\UpdateSupplier;
use App\Enums\SupplierType;
use App\Http\Requests\SupplierRequest;
use App\Models\Organisation;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class SupplierController
{
    /**
     * Show the suppliers of the admin's organisation.
     */
    public function index(Request $request, GetSupplierTableData $getTableData): Response
    {
        $organisation = $this->resolveOrganisation($request);

        return Inertia::render('organisation/suppliers/Index', [
            'suppliers' => $organisation->suppliers()
                ->orderBy('name')
                ->get()
                ->map(fn (Supplier $supplier): array => $getTableData->handle(
                    $supplier,
                    'Organisation',
                    route('organisation.suppliers.edit', $supplier),
                    route('organisation.suppliers.destroy', $supplier),
                )),
        ]);
    }

    /**
     * Show the create supplier page.
     */
    public function create(Request $request): Response
    {
        $this->resolveOrganisation($request);

        return Inertia::render('organisation/suppliers/Create', [
            'supplierTypes' => $this->supplierTypeOptions(),
        ]);
    }

    /**
     * Store a new supplier for the organisation.
     */
    public function store(SupplierRequest $request, CreateSupplier $createSupplier): RedirectResponse
    {
        $organisation = $this->resolveOrganisation($request);

        $createSupplier->handle($organisation, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Supplier created.')]);

        return to_route('organisation.suppliers.index');
    }

    /**
     * Show the edit supplier page.
     */
    public function edit(Request $request, Supplier $supplier, GetSupplierFormData $getFormData): Response
    {
        $organisation = $this->resolveOrganisation($request);
        $this->authorizeSupplier($organisation, $supplier);

        return Inertia::render('organisation/suppliers/Edit', [
            'supplier' => $getFormData->handle($supplier),
            'supplierTypes' => $this->supplierTypeOptions(),
        ]);
    }

    /**
     * Update the given organisation supplier.
     */
    public function update(SupplierRequest $request, Supplier $supplier, UpdateSupplier $updateSupplier): RedirectResponse
    {
        $organisation = $this->resolveOrganisation($request);
        $this->authorizeSupplier($organisation, $supplier);

        $updateSupplier->handle($supplier, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Supplier updated.')]);

        return to_route('organisation.suppliers.index');
    }

    /**
     * Delete the given organisation supplier.
     */
    public function destroy(Request $request, Supplier $supplier, DeleteSupplier $deleteSupplier): RedirectResponse
    {
        $organisation = $this->resolveOrganisation($request);
        $this->authorizeSupplier($organisation, $supplier);

        $deleteSupplier->handle($supplier);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Supplier deleted.')]);

        return to_route('organisation.suppliers.index');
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

    /**
     * Ensure the supplier belongs to the organisation.
     */
    private function authorizeSupplier(Organisation $organisation, Supplier $supplier): void
    {
        abort_unless(
            $supplier->owner_type === $organisation->getMorphClass()
                && $supplier->owner_id === $organisation->id,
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
