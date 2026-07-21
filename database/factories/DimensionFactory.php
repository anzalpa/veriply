<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Dimension;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Dimension>
 */
final class DimensionFactory extends Factory
{
    /**
     * The standard sheet sizes (length × width) in millimetres.
     *
     * @var list<array{int, int}>
     */
    private const array SIZES = [
        [2440, 1220],
        [2140, 1220],
        [1840, 1220],
        [1540, 1220],
        [2440, 920],
        [2140, 920],
        [1840, 920],
        [1540, 920],
        [1840, 760],
    ];

    /**
     * The standard sheet thicknesses in millimetres.
     *
     * @var list<int>
     */
    private const array THICKNESSES = [19, 18, 16, 15, 12, 8, 6];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        [$length, $width] = self::SIZES[fake()->numberBetween(0, count(self::SIZES) - 1)];

        return [
            'length_mm' => $length,
            'width_mm' => $width,
            'thickness_mm' => fake()->randomElement(self::THICKNESSES),
        ];
    }
}
