<?php

declare(strict_types=1);

namespace App\Actions\Suppliers;

use App\Models\Company;
use App\Models\Supplier;
use App\Models\Organisation;

final class CreateSupplier
{
    /**
     * Create a new supplier for the given owner (Organisation or Company).
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Organisation|Company $owner, array $data): Supplier
    {
        return $owner->suppliers()->create($data);
    }
}
