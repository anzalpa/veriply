<?php

declare(strict_types=1);

use App\Models\Standard;
use Database\Seeders\StandardSeeder;

it('seeds the IS 303 and IS 710 standards', function () {
    $this->seed(StandardSeeder::class);

    expect(Standard::count())->toBe(2)
        ->and(Standard::where('code', 'IS 303')->exists())->toBeTrue()
        ->and(Standard::where('code', 'IS 710')->exists())->toBeTrue();
});

it('seeds standards idempotently', function () {
    $this->seed(StandardSeeder::class);
    $this->seed(StandardSeeder::class);

    expect(Standard::count())->toBe(2);
});

it('rejects duplicate standard codes', function () {
    Standard::factory()->create(['code' => 'IS 303']);

    Standard::factory()->create(['code' => 'IS 303']);
})->throws(Illuminate\Database\UniqueConstraintViolationException::class);
