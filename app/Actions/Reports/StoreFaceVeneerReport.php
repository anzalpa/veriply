<?php

declare(strict_types=1);

namespace App\Actions\Reports;

use App\Models\FaceVeneerReport;

final class StoreFaceVeneerReport
{
    /**
     * The nominal face veneer thickness in millimetres.
     */
    public const float THICKNESS = 0.3;

    /**
     * The inclusive pass range for the observed thickness in millimetres.
     */
    public const float OBSERVED_MIN = 0.29;

    public const float OBSERVED_MAX = 0.31;

    /**
     * The inclusive pass range for the moisture content as a percentage.
     */
    public const float MOISTURE_MIN = 8.0;

    public const float MOISTURE_MAX = 10.0;

    /**
     * Store (or replace) the face veneer report for an invoice, deriving
     * the pass/fail remark from the recorded values.
     *
     * @param  array{invoice_id: int, supplier_id: int|null, species_id: int|null, date: string, thickness: float, thickness_observed: float, moisture_content: float}  $data
     */
    public function handle(array $data): FaceVeneerReport
    {
        return FaceVeneerReport::query()->updateOrCreate(
            ['invoice_id' => $data['invoice_id']],
            [
                'supplier_id' => $data['supplier_id'],
                'species_id' => $data['species_id'],
                'date' => $data['date'],
                'thickness' => $data['thickness'],
                'thickness_observed' => $data['thickness_observed'],
                'moisture_content' => $data['moisture_content'],
                'passed' => $this->passes(
                    $data['thickness'],
                    $data['thickness_observed'],
                    $data['moisture_content'],
                ),
            ],
        );
    }

    /**
     * Whether the recorded values all fall within their pass ranges.
     */
    private function passes(float $thickness, float $observed, float $moisture): bool
    {
        return abs($thickness - self::THICKNESS) < 0.001
            && $observed >= self::OBSERVED_MIN && $observed <= self::OBSERVED_MAX
            && $moisture >= self::MOISTURE_MIN && $moisture <= self::MOISTURE_MAX;
    }
}
