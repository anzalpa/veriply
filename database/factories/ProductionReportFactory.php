<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\License;
use App\Models\Species;
use App\Models\BendingClass;
use App\Models\ProductionReport;
use App\Actions\Reports\StoreProductionReport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductionReport>
 */
final class ProductionReportFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $sequence = fake()->numberBetween(1, 999);
        $sold = fake()->numberBetween(1, 1000);

        return [
            'invoice_id' => Invoice::factory(),
            'license_id' => License::factory(),
            'bending_class_id' => BendingClass::factory(),
            'species_id' => Species::factory(),
            'sequence' => $sequence,
            'control_unit' => 'APB/'.mb_str_pad((string) $sequence, 2, '0', STR_PAD_LEFT),
            'date' => fake()->date(),
            'adhesive_constituent' => StoreProductionReport::ADHESIVE_CONSTITUENT,
            'core_species' => StoreProductionReport::CORE_SPECIES,
            'construction' => 'As per '.StoreProductionReport::DEFAULT_STANDARD,
            'moisture_content' => fake()->randomFloat(2, StoreProductionReport::MOISTURE_MIN, StoreProductionReport::MOISTURE_MAX),
            'glue_adhesion_passed' => true,
            'squareness_passed' => true,
            'inspected' => $sold,
            'passed' => $sold,
            'rejected' => 0,
            'type_grade' => StoreProductionReport::TYPE_GRADE,
            'formaldehyde_content' => StoreProductionReport::FORMALDEHYDE_CONTENT,
        ];
    }
}
