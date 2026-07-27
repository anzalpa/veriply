<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\DimensionAttribute;
use App\Enums\ToleranceUnit;
use App\Models\DimensionTolerance;
use App\Models\Standard;
use Illuminate\Database\Seeder;

final class DimensionToleranceSeeder extends Seeder
{
    /**
     * The tolerances on the dimensions of finished plywood boards, from
     * IS 303 Table 3 (clause 8.4), keyed by standard code.
     *
     * Squareness and edge straightness are stated as "2 mm/1 000 mm or 0.2
     * percent", a maximum rather than a range, so they carry no lower
     * tolerance: any deviation from zero up to the limit passes.
     *
     * @var array<string, list<array{
     *     attribute: DimensionAttribute,
     *     lower: float|null,
     *     upper: float,
     *     unit: ToleranceUnit,
     *     minThickness?: float,
     *     maxThickness?: float,
     * }>>
     */
    private array $tolerances = [
        'IS 303' => [
            [
                'attribute' => DimensionAttribute::Length,
                'lower' => -3,
                'upper' => 6,
                'unit' => ToleranceUnit::Millimetre,
            ],
            [
                'attribute' => DimensionAttribute::Width,
                'lower' => -1,
                'upper' => 3,
                'unit' => ToleranceUnit::Millimetre,
            ],
            [
                'attribute' => DimensionAttribute::Thickness,
                'lower' => -10,
                'upper' => 10,
                'unit' => ToleranceUnit::Percent,
                'maxThickness' => 6,
            ],
            [
                'attribute' => DimensionAttribute::Thickness,
                'lower' => -5,
                'upper' => 5,
                'unit' => ToleranceUnit::Percent,
                'minThickness' => 6,
            ],
            [
                'attribute' => DimensionAttribute::Squareness,
                'lower' => null,
                'upper' => 0.2,
                'unit' => ToleranceUnit::Percent,
            ],
            [
                'attribute' => DimensionAttribute::EdgeStraightness,
                'lower' => null,
                'upper' => 0.2,
                'unit' => ToleranceUnit::Percent,
            ],
        ],
    ];

    /**
     * Seed the dimension tolerances of every standard that states them.
     *
     * Standards with no tolerances recorded here are skipped rather than
     * emptied, so the seeder can be re-run once more are added.
     */
    public function run(): void
    {
        $rows = [];

        foreach ($this->tolerances as $code => $tolerances) {
            $standard = Standard::query()->where('code', $code)->first();

            if ($standard === null) {
                continue;
            }

            foreach ($tolerances as $tolerance) {
                $rows[] = [
                    'standard_id' => $standard->id,
                    'attribute' => $tolerance['attribute']->value,
                    'lower_tolerance' => $tolerance['lower'],
                    'upper_tolerance' => $tolerance['upper'],
                    'unit' => $tolerance['unit']->value,
                    'min_thickness_mm' => $tolerance['minThickness'] ?? 0,
                    'max_thickness_mm' => $tolerance['maxThickness'] ?? null,
                ];
            }
        }

        if ($rows === []) {
            return;
        }

        DimensionTolerance::query()->upsert(
            $rows,
            ['standard_id', 'attribute', 'min_thickness_mm'],
            ['lower_tolerance', 'upper_tolerance', 'unit', 'max_thickness_mm'],
        );
    }
}
