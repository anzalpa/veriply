<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Company;
use App\Models\Supplier;
use App\Enums\SupplierType;
use App\Models\Organisation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplier>
 */
final class SupplierFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'owner_type' => (new Company)->getMorphClass(),
            'owner_id' => Company::factory(),
            'name' => fake()->company(),
            'type' => fake()->randomElement(SupplierType::cases()),
        ];
    }

    /**
     * Make the supplier belong to the given organisation or company.
     */
    public function ownedBy(Model $owner): static
    {
        return $this->state(fn (array $attributes): array => [
            'owner_type' => $owner->getMorphClass(),
            'owner_id' => $owner->getKey(),
        ]);
    }

    /**
     * Make the supplier belong to a new organisation.
     */
    public function forOrganisation(): static
    {
        return $this->state(fn (array $attributes): array => [
            'owner_type' => (new Organisation)->getMorphClass(),
            'owner_id' => Organisation::factory(),
        ]);
    }
}
