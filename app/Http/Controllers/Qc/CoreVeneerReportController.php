<?php

declare(strict_types=1);

namespace App\Http\Controllers\Qc;

use Illuminate\Http\JsonResponse;
use App\Actions\Reports\StoreCoreVeneerReport;
use App\Http\Requests\Qc\StoreCoreVeneerReportRequest;

final class CoreVeneerReportController
{
    /**
     * Store (or replace) the core veneer report for an invoice.
     */
    public function store(
        StoreCoreVeneerReportRequest $request,
        StoreCoreVeneerReport $storeCoreVeneerReport,
    ): JsonResponse {
        $report = $storeCoreVeneerReport->handle($request->payload());

        return response()->json([
            'report' => [
                'id' => $report->id,
                'passed' => $report->passed,
            ],
        ], 201);
    }
}
