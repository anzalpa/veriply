<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Scale;
use App\Models\User;
use App\Models\Brand;
use App\Models\Company;
use App\Models\License;
use App\Models\Standard;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @method static withBrands(list<string> $names)
 *
 * @extends Factory<License>
 */
final class LicenseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'qc_user_id' => null,
            'standard_id' => Standard::factory(),
            'bending_class_id' => null,
            'cml_number' => (string) fake()->unique()->numberBetween(1000000, 9999999),
            'name' => fake()->words(3, true),
            'color' => null,
            'invoice_number_pattern' => null,
            'granted_at' => fake()->dateTimeBetween('-2 years', 'now')->format('Y-m-d'),
            'scale' => fake()->randomElement(Scale::cases()),
            'expires_at' => null,
        ];
    }

    /**
     * Attach the given brand names to the license.
     *
     * @param  list<string>  $names
     */
    public function withBrands(array $names): static
    {
        return $this->afterCreating(function (License $license) use ($names): void {
            foreach ($names as $name) {
                $license->brands()->create(['name' => $name]);
            }
        });
    }

    /**
     * Assign the given user as the license's quality controller.
     */
    public function assignedTo(User $qualityController): static
    {
        return $this->state(fn (array $attributes): array => [
            'qc_user_id' => $qualityController->id,
        ]);
    }

    /**
     * Indicate that the license has expired.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'expires_at' => now()->subDay(),
        ]);
    }
}
