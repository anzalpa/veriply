<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Dimension;
use App\Models\DimensionReport;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DimensionReport>
 */
final class DimensionReportFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'dimension_id' => Dimension::factory(),
            'date' => fake()->date(),
            'length_observed' => '2441.00',
            'width_observed' => '1221.00',
            'thickness_observed_min' => '6.10',
            'thickness_observed_max' => '6.30',
            'edge_straightness_percent' => '0.08',
            'squareness_percent' => '0.06',
            'workmanship' => 'Confirm',
            'remark' => '10 samples tested',
        ];
    }
}
