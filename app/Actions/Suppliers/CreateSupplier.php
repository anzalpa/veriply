<?php

declare(strict_types=1);

namespace App\Actions\Suppliers;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Model;

final class CreateSupplier
{
    /**
     * Create a new supplier for the given owner (Organisation or Company).
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Model $owner, array $data): Supplier
    {
        return $owner->suppliers()->create($data);
    }
}
