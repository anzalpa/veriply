<?php

declare(strict_types=1);

namespace App\Http\Controllers\Qc;

use App\Http\Requests\Qc\StoreFaceVeneerReportRequest;
use App\Models\FaceVeneerReport;
use Illuminate\Http\JsonResponse;

final class FaceVeneerReportController
{
    /**
     * The nominal face veneer thickness in millimetres.
     */
    private const float THICKNESS = 0.3;

    /**
     * The inclusive pass range for the observed thickness in millimetres.
     */
    private const float OBSERVED_MIN = 0.29;

    private const float OBSERVED_MAX = 0.31;

    /**
     * The inclusive pass range for the moisture content as a percentage.
     */
    private const float MOISTURE_MIN = 8.0;

    private const float MOISTURE_MAX = 10.0;

    /**
     * Store (or replace) the face veneer report for an invoice, deriving
     * the pass/fail remark from the recorded values.
     */
    public function store(StoreFaceVeneerReportRequest $request): JsonResponse
    {
        $data = $request->payload();
        $passed = $this->passes($data['thickness'], $data['thickness_observed'], $data['moisture_content']);

        $report = FaceVeneerReport::query()->updateOrCreate(
            ['invoice_id' => $data['invoice_id']],
            [
                'supplier_id' => $data['supplier_id'],
                'species_id' => $data['species_id'],
                'date' => $data['date'],
                'thickness' => $data['thickness'],
                'thickness_observed' => $data['thickness_observed'],
                'moisture_content' => $data['moisture_content'],
                'passed' => $passed,
            ],
        );

        return response()->json([
            'report' => [
                'id' => $report->id,
                'passed' => $report->passed,
            ],
        ], 201);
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
