<?php

declare(strict_types=1);

namespace App\Http\Controllers\Qc;

use App\Actions\Reports\StoreFaceVeneerReport;
use App\Http\Requests\Qc\StoreFaceVeneerReportRequest;
use Illuminate\Http\JsonResponse;

final class FaceVeneerReportController
{
    /**
     * Store (or replace) the face veneer report for an invoice.
     */
    public function store(
        StoreFaceVeneerReportRequest $request,
        StoreFaceVeneerReport $storeFaceVeneerReport,
    ): JsonResponse {
        $report = $storeFaceVeneerReport->handle($request->payload());

        return response()->json([
            'report' => [
                'id' => $report->id,
                'passed' => $report->passed,
            ],
        ], 201);
    }
}
