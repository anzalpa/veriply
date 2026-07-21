<?php

declare(strict_types=1);

namespace App\Actions\Suppliers;

use App\Models\Supplier;

final class GetSupplierFormData
{
    /**
     * The supplier fields used to prefill the edit form.
     *
     * @return array<string, mixed>
     */
    public function handle(Supplier $supplier): array
    {
        return [
            'id' => $supplier->id,
            'name' => $supplier->name,
            'type' => $supplier->type->value,
        ];
    }
}
