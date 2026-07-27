<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\DimensionAttribute;
use App\Enums\ToleranceUnit;
use App\Models\DimensionTolerance;
use App\Models\Standard;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DimensionTolerance>
 */
final class DimensionToleranceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'standard_id' => Standard::factory(),
            'attribute' => DimensionAttribute::Length,
            'lower_tolerance' => -3,
            'upper_tolerance' => 6,
            'unit' => ToleranceUnit::Millimetre,
            'min_thickness_mm' => 0,
            'max_thickness_mm' => null,
        ];
    }
}
