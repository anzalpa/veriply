<?php

declare(strict_types=1);

namespace App\Actions\Suppliers;

use App\Models\Supplier;

final class DeleteSupplier
{
    /**
     * Delete the given supplier.
     */
    public function handle(Supplier $supplier): void
    {
        $supplier->delete();
    }
}
