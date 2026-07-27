<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\License;
use App\Models\BendingClass;
use App\Models\StaticBendingReport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StaticBendingReport>
 */
final class StaticBendingReportFactory extends Factory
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
            'bending_class_id' => BendingClass::factory(),
            'moe_along_average' => fake()->randomFloat(2, 1000, 6000),
            'moe_along_minimum' => fake()->randomFloat(2, 100, 1000),
            'moe_across_average' => fake()->randomFloat(2, 1000, 6000),
            'moe_across_minimum' => fake()->randomFloat(2, 100, 1000),
            'mor_along_average' => fake()->randomFloat(2, 10, 60),
            'mor_along_minimum' => fake()->randomFloat(2, 1, 10),
            'mor_across_average' => fake()->randomFloat(2, 10, 60),
            'mor_across_minimum' => fake()->randomFloat(2, 1, 10),
        ];
    }
}
