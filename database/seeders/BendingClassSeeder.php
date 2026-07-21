<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\BendingClass;
use Illuminate\Database\Seeder;

final class BendingClassSeeder extends Seeder
{
    /**
     * The minimum average values from IS 303 Table 4 (clause 11.5), keyed by
     * bending class: [MoE min average, MoR min average] in N/mm².
     *
     * @var array<string, array{int, int}>
     */
    private array $requirements = [
        'Bending Class 10' => [1000, 10],
        'Bending Class 20' => [2000, 20],
        'Bending Class 30' => [3000, 30],
        'Bending Class 40' => [4000, 40],
        'Bending Class 50' => [5000, 50],
    ];

    /**
     * Seed the bending classes with their pass values.
     *
     * Clause 11.5 allows no individual value to fall short of the specified
     * average by more than 10 percent, so the minimum allowed individual
     * values (90 percent of the average) are derived from the table and
     * stored alongside the averages.
     */
    public function run(): void
    {
        $rows = [];

        foreach ($this->requirements as $name => [$moeMinAverage, $morMinAverage]) {
            $rows[] = [
                'name' => $name,
                'moe_min_average' => $moeMinAverage,
                'moe_min_individual' => $moeMinAverage * 0.9,
                'mor_min_average' => $morMinAverage,
                'mor_min_individual' => $morMinAverage * 0.9,
            ];
        }

        BendingClass::query()->upsert(
            $rows,
            ['name'],
            ['moe_min_average', 'moe_min_individual', 'mor_min_average', 'mor_min_individual'],
        );
    }
}
