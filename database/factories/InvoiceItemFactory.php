<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Dimension;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvoiceItem>
 */
final class InvoiceItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = fake()->numberBetween(10, 200);
        $squareMeter = $quantity * 2.9768;
        $rate = fake()->randomFloat(2, 50, 150);

        return [
            'invoice_id' => Invoice::factory(),
            'dimension_id' => Dimension::factory(),
            'quantity' => $quantity,
            'square_meter' => number_format($squareMeter, 4, '.', ''),
            'rate' => $rate,
            'amount' => number_format($squareMeter * $rate, 2, '.', ''),
        ];
    }
}
