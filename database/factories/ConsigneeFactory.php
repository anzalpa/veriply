<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Company;
use App\Models\Consignee;
use App\Models\Country;
use App\Models\District;
use App\Models\Organisation;
use App\Models\State;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends Factory<Consignee>
 */
final class ConsigneeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $country = Country::factory()->create();
        $state = State::factory()->for($country)->create();
        $district = District::factory()->for($state)->create();

        return [
            'owner_type' => (new Company)->getMorphClass(),
            'owner_id' => Company::factory(),
            'name' => fake()->company(),
            'address' => fake()->streetAddress(),
            'country_id' => $country->id,
            'state_id' => $state->id,
            'district_id' => $district->id,
            'city' => fake()->city(),
            'pincode' => (string) fake()->numberBetween(100000, 999999),
            'telephone' => fake()->numerify('0## ########'),
            'mobile' => fake()->numerify('9#########'),
            'email' => fake()->companyEmail(),
        ];
    }

    /**
     * Make the consignee belong to the given organisation or company.
     */
    public function ownedBy(Model $owner): static
    {
        return $this->state(fn (array $attributes): array => [
            'owner_type' => $owner->getMorphClass(),
            'owner_id' => $owner->getKey(),
        ]);
    }

    /**
     * Make the consignee belong to a new organisation.
     */
    public function forOrganisation(): static
    {
        return $this->state(fn (array $attributes): array => [
            'owner_type' => (new Organisation)->getMorphClass(),
            'owner_id' => Organisation::factory(),
        ]);
    }
}
