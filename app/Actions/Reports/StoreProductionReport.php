<?php

declare(strict_types=1);

namespace App\Actions\Reports;

use App\Models\Invoice;
use App\Models\License;
use App\Models\ProductionReport;

final class StoreProductionReport
{
    /**
     * The adhesive the boards are pressed with.
     */
    public const string ADHESIVE_CONSTITUENT = 'MR Resin';

    /**
     * The timber species of the core veneer, the same for every board.
     */
    public const string CORE_SPECIES = 'Hardwood';

    /**
     * The inclusive pass range for the moisture content as a percentage.
     */
    public const float MOISTURE_MIN = 8.0;

    public const float MOISTURE_MAX = 10.0;

    /**
     * The standard the construction is stated against when the license
     * names none.
     */
    public const string DEFAULT_STANDARD = 'IS 303';

    /**
     * The type and grade, and the formaldehyde content. Both belong to
     * the license and will be collected on its settings page; until then
     * every report is recorded with these.
     */
    public const string TYPE_GRADE = 'AA / MR';

    public const string FORMALDEHYDE_CONTENT = 'E1';

    /**
     * How the construction of the plywood is stated, against the standard
     * the license is issued under. Shown while the report is entered and
     * recorded with it, so both read the same.
     */
    public static function constructionFor(License $license): string
    {
        $standard = $license->standard()->first();

        return 'As per '.($standard->code ?? self::DEFAULT_STANDARD);
    }

    /**
     * Store (or replace) the production report for an invoice. Only the
     * tested values are entered: the control unit, the counts inspected
     * and the license's own details are derived here, so a report always
     * agrees with the invoice and the license it belongs to.
     *
     * @param  array{species_id: int|null, bending_class_id: int|null, date: string, moisture_content: float}  $data
     */
    public function handle(License $license, Invoice $invoice, array $data): ProductionReport
    {
        $report = ProductionReport::query()->firstOrNew(['invoice_id' => $invoice->id]);

        // The control unit is handed out once and then kept: a corrected
        // report keeps the number it was recorded under.
        if (! $report->exists) {
            $sequence = $this->nextSequence($license);

            $report->fill([
                'sequence' => $sequence,
                'control_unit' => $license->controlUnitFor($sequence),
            ]);
        }

        $sold = (int) $invoice->quantity;

        $report->fill([
            'license_id' => $license->id,
            // Prefilled from the license, but graded at whatever class the
            // report was recorded under.
            'bending_class_id' => $data['bending_class_id'],
            'species_id' => $data['species_id'],
            'date' => $data['date'],
            'adhesive_constituent' => self::ADHESIVE_CONSTITUENT,
            'core_species' => self::CORE_SPECIES,
            'construction' => self::constructionFor($license),
            'moisture_content' => $data['moisture_content'],
            'glue_adhesion_passed' => true,
            'squareness_passed' => true,
            // Every plywood sold is inspected, and none is rejected.
            'inspected' => $sold,
            'passed' => $sold,
            'rejected' => 0,
            'type_grade' => self::TYPE_GRADE,
            'formaldehyde_content' => self::FORMALDEHYDE_CONTENT,
        ])->save();

        return $report;
    }

    /**
     * The next running number for the license, one past the highest it
     * has handed out.
     */
    private function nextSequence(License $license): int
    {
        /** @var int|null $highest */
        $highest = $license->productionReports()->max('sequence');

        return ($highest ?? 0) + 1;
    }
}
