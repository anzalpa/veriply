<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Dimension;
use Illuminate\Database\Seeder;

final class DimensionSeeder extends Seeder
{
    /**
     * The standard sheet sizes (length × width) in millimetres.
     *
     * @var list<array{int, int}>
     */
    private array $sizes = [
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
    private array $thicknesses = [19, 18, 16, 15, 12, 8, 6];

    /**
     * Seed every standard plywood dimension shared across licenses.
     */
    public function run(): void
    {
        $rows = [];

        foreach ($this->sizes as [$length, $width]) {
            foreach ($this->thicknesses as $thickness) {
                $rows[] = [
                    'length_mm' => $length,
                    'width_mm' => $width,
                    'thickness_mm' => $thickness,
                ];
            }
        }

        Dimension::query()->upsert($rows, ['length_mm', 'width_mm', 'thickness_mm']);
    }
}
