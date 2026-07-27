<?php

declare(strict_types=1);

namespace App\Actions\Suppliers;

use App\Models\Supplier;

final class UpdateSupplier
{
    /**
     * Update the given supplier with the provided data.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Supplier $supplier, array $data): Supplier
    {
        $supplier->update($data);

        return $supplier->refresh();
    }
}
