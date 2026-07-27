<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\FaceVeneerReport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FaceVeneerReport>
 */
final class FaceVeneerReportFactory extends Factory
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
            'supplier_id' => null,
            'species_id' => null,
            'date' => fake()->date(),
            'thickness' => '0.30',
            'thickness_observed' => fake()->randomElement(['0.29', '0.30', '0.31']),
            'moisture_content' => fake()->randomFloat(2, 8, 10),
            'passed' => true,
        ];
    }
}
