<?php

declare(strict_types=1);

use App\Models\BendingClass;
use Database\Seeders\BendingClassSeeder;

it('seeds every bending class with its pass values', function () {
    $this->seed(BendingClassSeeder::class);

    expect(BendingClass::count())->toBe(5);

    $class30 = BendingClass::where('name', 'Bending Class 30')->firstOrFail();

    expect($class30->moe_min_average)->toBe('3000.00')
        ->and($class30->moe_min_individual)->toBe('2700.00')
        ->and($class30->mor_min_average)->toBe('30.00')
        ->and($class30->mor_min_individual)->toBe('27.00');
});

it('seeds bending classes idempotently', function () {
    $this->seed(BendingClassSeeder::class);
    $this->seed(BendingClassSeeder::class);

    expect(BendingClass::count())->toBe(5);
});

it('rejects duplicate bending class names', function () {
    BendingClass::factory()->create(['name' => 'Bending Class 10']);

    BendingClass::factory()->create(['name' => 'Bending Class 10']);
})->throws(Illuminate\Database\UniqueConstraintViolationException::class);
