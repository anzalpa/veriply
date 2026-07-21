<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\CoreVeneerReport;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CoreVeneerReport>
 */
final class CoreVeneerReportFactory extends Factory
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
            'species_id' => null,
            'date' => fake()->date(),
            'thickness' => '1.60',
            'thickness_observed' => fake()->randomElement(['1.61', '1.62', '1.63']),
            'moisture_content' => fake()->randomFloat(2, 8, 10),
            'passed' => true,
        ];
    }
}
