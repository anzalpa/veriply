<?php

declare(strict_types=1);

namespace App\Http\Controllers\Qc;

use App\Http\Requests\Qc\StoreDimensionReportRequest;
use App\Models\DimensionReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

final class DimensionReportController
{
    /**
     * Store (or replace) the dimension report for an invoice: one row of
     * measurements per sheet size sold on it.
     */
    public function store(StoreDimensionReportRequest $request): JsonResponse
    {
        $data = $request->payload();

        $reports = DB::transaction(function () use ($data): array {
            $ids = [];

            foreach ($data['rows'] as $row) {
                $report = DimensionReport::query()->updateOrCreate(
                    [
                        'invoice_id' => $data['invoice_id'],
                        'dimension_id' => $row['dimension_id'],
                    ],
                    $row,
                );

                $ids[] = $report->id;
            }

            // Sizes dropped from the report are no longer part of it.
            DimensionReport::query()
                ->where('invoice_id', $data['invoice_id'])
                ->whereNotIn('id', $ids)
                ->delete();

            return $ids;
        });

        return response()->json(['reports' => $reports], 201);
    }
}
