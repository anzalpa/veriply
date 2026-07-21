<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BendingClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BendingClass>
 */
final class BendingClassFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $moeMinAverage = fake()->numberBetween(10, 60) * 100;
        $morMinAverage = $moeMinAverage / 100;

        return [
            'name' => 'Bending Class '.fake()->unique()->numberBetween(100, 999),
            'moe_min_average' => $moeMinAverage,
            'moe_min_individual' => $moeMinAverage * 0.9,
            'mor_min_average' => $morMinAverage,
            'mor_min_individual' => $morMinAverage * 0.9,
        ];
    }
}
