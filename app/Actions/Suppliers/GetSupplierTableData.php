<?php

declare(strict_types=1);

namespace App\Actions\Suppliers;

use App\Models\Supplier;

final class GetSupplierTableData
{
    /**
     * Map a supplier to a table row, including the per-row action URLs
     * (null when the viewer cannot edit or delete it in this context).
     *
     * @return array<string, mixed>
     */
    public function handle(Supplier $supplier, string $scope, ?string $editUrl, ?string $deleteUrl): array
    {
        return [
            'id' => $supplier->id,
            'name' => $supplier->name,
            'type' => $supplier->type->label(),
            'type_value' => $supplier->type->value,
            'scope' => $scope,
            'edit_url' => $editUrl,
            'delete_url' => $deleteUrl,
        ];
    }
}
