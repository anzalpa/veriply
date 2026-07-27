<?php

declare(strict_types=1);

namespace App\Actions\Reports;

use App\Models\StaticBendingReport;

final class StoreStaticBendingReport
{
    /**
     * Store (or replace) the static bending report for an invoice.
     *
     * The bending class is recorded as it was chosen on the step, which
     * starts out as the class the license is held at, rather than being
     * read off the measured values.
     *
     * @param  array{
     *     license_id: int,
     *     invoice_id: int,
     *     dimension_id: int,
     *     bending_class_id: int,
     *     moe_along_average: float, moe_along_minimum: float,
     *     moe_across_average: float, moe_across_minimum: float,
     *     mor_along_average: float, mor_along_minimum: float,
     *     mor_across_average: float, mor_across_minimum: float,
     * }  $data
     */
    public function handle(array $data): StaticBendingReport
    {
        return StaticBendingReport::query()->updateOrCreate(
            ['invoice_id' => $data['invoice_id']],
            $data,
        );
    }
}
