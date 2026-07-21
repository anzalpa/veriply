<?php

declare(strict_types=1);

use App\Models\Dimension;
use Database\Seeders\DimensionSeeder;

it('seeds every standard sheet size and thickness combination', function () {
    $this->seed(DimensionSeeder::class);

    expect(Dimension::count())->toBe(63)
        ->and(Dimension::where([
            'length_mm' => 2440,
            'width_mm' => 1220,
            'thickness_mm' => 18,
        ])->exists())->toBeTrue();
});

it('seeds dimensions idempotently', function () {
    $this->seed(DimensionSeeder::class);
    $this->seed(DimensionSeeder::class);

    expect(Dimension::count())->toBe(63);
});

it('rejects duplicate dimensions', function () {
    Dimension::factory()->create(['length_mm' => 2440, 'width_mm' => 1220, 'thickness_mm' => 18]);

    Dimension::factory()->create(['length_mm' => 2440, 'width_mm' => 1220, 'thickness_mm' => 18]);
})->throws(Illuminate\Database\UniqueConstraintViolationException::class);

it('formats a human-readable label', function () {
    $dimension = Dimension::factory()->create([
        'length_mm' => 2440,
        'width_mm' => 1220,
        'thickness_mm' => 18,
    ]);

    expect($dimension->label)->toBe('2440 × 1220 × 18 mm');
});

it('formats fractional thicknesses in the label', function () {
    $dimension = Dimension::factory()->create([
        'length_mm' => 1220,
        'width_mm' => 1220,
        'thickness_mm' => 0.3,
    ]);

    expect($dimension->label)->toBe('1220 × 1220 × 0.3 mm');
});
