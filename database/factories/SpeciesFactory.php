<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Company;
use App\Models\Species;
use App\Enums\SpeciesType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Species>
 */
final class SpeciesFactory extends Factory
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
            'name' => fake()->unique()->words(2, true),
            'type' => SpeciesType::CoreVeneer,
            'position' => fake()->numberBetween(1, 20),
        ];
    }

    /**
     * Indicate that the species is used for face veneer.
     */
    public function faceVeneer(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => SpeciesType::FaceVeneer,
        ]);
    }
}
