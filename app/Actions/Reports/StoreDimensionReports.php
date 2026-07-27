<?php

declare(strict_types=1);

namespace App\Actions\Reports;

use App\Models\DimensionReport;
use Illuminate\Support\Facades\DB;

final class StoreDimensionReports
{
    /**
     * Store (or replace) the dimension report for an invoice: one row of
     * measurements per sheet size sold on it. Sizes dropped from the
     * report are no longer part of it.
     *
     * @param  array{
     *     invoice_id: int,
     *     rows: list<array{dimension_id: int, date: string, length_observed: float, width_observed: float, thickness_observed_min: float, thickness_observed_max: float, edge_straightness_percent: float, squareness_percent: float, workmanship: string, remark: string}>,
     * }  $data
     * @return list<int>
     */
    public function handle(array $data): array
    {
        return DB::transaction(function () use ($data): array {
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

            DimensionReport::query()
                ->where('invoice_id', $data['invoice_id'])
                ->whereNotIn('id', $ids)
                ->delete();

            return $ids;
        });
    }
}
