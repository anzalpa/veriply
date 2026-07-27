<?php

declare(strict_types=1);

namespace App\Http\Controllers\Qc;

use App\Actions\Reports\StoreDimensionReports;
use App\Http\Requests\Qc\StoreDimensionReportRequest;
use Illuminate\Http\JsonResponse;

final class DimensionReportController
{
    /**
     * Store (or replace) the dimension report for an invoice: one row of
     * measurements per sheet size sold on it.
     */
    public function store(
        StoreDimensionReportRequest $request,
        StoreDimensionReports $storeDimensionReports,
    ): JsonResponse {
        return response()->json([
            'reports' => $storeDimensionReports->handle($request->payload()),
        ], 201);
    }
}
