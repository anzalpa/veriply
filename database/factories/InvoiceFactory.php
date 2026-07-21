<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Company;
use App\Models\Consignee;
use App\Models\Invoice;
use App\Models\License;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
final class InvoiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = fake()->numberBetween(10, 500);
        $squareMeter = $quantity * 2.9768;
        $amount = fake()->randomFloat(2, 10000, 500000);
        $tax = round($amount * 0.18, 2);

        return [
            'company_id' => Company::factory(),
            'license_id' => License::factory(),
            'consignee_id' => Consignee::factory(),
            'date' => fake()->date(),
            'invoice_no' => fake()->unique()->bothify('APB-###'),
            'quantity' => $quantity,
            'square_meter' => number_format($squareMeter, 4, '.', ''),
            'amount' => $amount,
            'tax' => $tax,
            'grand_total' => number_format($amount + $tax, 2, '.', ''),
            'path' => 'invoices/'.fake()->uuid().'.pdf',
        ];
    }
}
