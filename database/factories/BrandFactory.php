<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Brand;
use App\Models\License;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Brand>
 */
final class BrandFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'license_id' => License::factory(),
            'name' => fake()->unique()->company(),
        ];
    }
}
