<?php

declare(strict_types=1);

use App\Models\Standard;
use App\Enums\ToleranceUnit;
use App\Enums\DimensionAttribute;
use App\Models\DimensionTolerance;
use Database\Seeders\StandardSeeder;
use Database\Seeders\DimensionToleranceSeeder;

it('seeds the IS 303 tolerance table', function () {
    $this->seed(StandardSeeder::class);
    $this->seed(DimensionToleranceSeeder::class);

    $standard = Standard::where('code', 'IS 303')->firstOrFail();

    expect($standard->dimensionTolerances()->count())->toBe(6);
});

it('leaves standards without a recorded tolerance table alone', function () {
    $this->seed(DimensionToleranceSeeder::class);

    expect(DimensionTolerance::query()->count())->toBe(0);
});

it('can be re-run without duplicating rows', function () {
    $this->seed(StandardSeeder::class);
    $this->seed(DimensionToleranceSeeder::class);
    $this->seed(DimensionToleranceSeeder::class);

    expect(DimensionTolerance::query()->count())->toBe(6);
});

it('restores an edited tolerance when re-seeded', function () {
    $this->seed(StandardSeeder::class);
    $this->seed(DimensionToleranceSeeder::class);

    $length = DimensionTolerance::query()
        ->where('attribute', DimensionAttribute::Length)
        ->firstOrFail();
    $length->update(['upper_tolerance' => 99]);

    $this->seed(DimensionToleranceSeeder::class);

    expect($length->refresh()->upper_tolerance)->toBe(6.0);
});

it('gives the pass range for a dimension measured in millimetres', function (
    DimensionAttribute $attribute,
    float $nominal,
    float $expectedMin,
    float $expectedMax,
) {
    $this->seed(StandardSeeder::class);
    $this->seed(DimensionToleranceSeeder::class);

    $tolerance = DimensionTolerance::query()
        ->where('attribute', $attribute)
        ->firstOrFail();

    expect($tolerance->allowedRange($nominal))->toBe([$expectedMin, $expectedMax]);
})->with([
    // A 2440 mm board passes from 2437 mm to 2446 mm (+6 mm, -3 mm).
    'length' => [DimensionAttribute::Length, 2440.0, 2437.0, 2446.0],
    // A 1220 mm board passes from 1219 mm to 1223 mm (+3 mm, -1 mm).
    'width' => [DimensionAttribute::Width, 1220.0, 1219.0, 1223.0],
]);

it('gives the pass range for thickness from the band the board falls in', function (
    float $nominal,
    float $expectedMin,
    float $expectedMax,
) {
    $this->seed(StandardSeeder::class);
    $this->seed(DimensionToleranceSeeder::class);

    $tolerance = DimensionTolerance::query()
        ->where('attribute', DimensionAttribute::Thickness)
        ->forThickness($nominal)
        ->sole();

    expect($tolerance->allowedRange($nominal))->toBe([$expectedMin, $expectedMax]);
})->with([
    // Under 6 mm the tolerance is ± 10 percent.
    '4 mm' => [4.0, 3.6, 4.4],
    // From 6 mm up it is ± 5 percent.
    'exactly 6 mm' => [6.0, 5.7, 6.3],
    '18 mm' => [18.0, 17.1, 18.9],
]);

it('treats squareness and edge straightness as a maximum deviation', function (
    DimensionAttribute $attribute,
) {
    $this->seed(StandardSeeder::class);
    $this->seed(DimensionToleranceSeeder::class);

    $tolerance = DimensionTolerance::query()
        ->where('attribute', $attribute)
        ->firstOrFail();

    // 0.2 percent of a 2440 mm edge is 2 mm per 1 000 mm, so 4.88 mm.
    expect($tolerance->allowedRange(2440.0))->toBe([0.0, 4.88]);
})->with([
    'squareness' => [DimensionAttribute::Squareness],
    'edge straightness' => [DimensionAttribute::EdgeStraightness],
]);

it('keeps a tolerance to the standard it belongs to', function () {
    $standard = Standard::factory()->create();
    $tolerance = DimensionTolerance::factory()->for($standard)->create();

    expect($tolerance->standard->is($standard))->toBeTrue()
        ->and($tolerance->unit)->toBe(ToleranceUnit::Millimetre);
});

it('drops the tolerances of a standard when the standard is deleted', function () {
    $standard = Standard::factory()->create();
    DimensionTolerance::factory()->for($standard)->create();

    $standard->delete();

    expect(DimensionTolerance::query()->count())->toBe(0);
});
