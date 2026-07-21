<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Standard;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Standard>
 */
final class StandardFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'IS '.fake()->unique()->numberBetween(100, 9999),
            'name' => fake()->words(3, true),
        ];
    }
}
