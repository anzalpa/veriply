<?php

declare(strict_types=1);

namespace App\Actions\Invoices;

use App\Models\Invoice;
use App\Models\Species;
use App\Models\Supplier;
use App\Models\Consignee;
use App\Models\Dimension;
use App\Models\InvoiceItem;
use App\Models\BendingClass;
use App\Models\DimensionReport;

/**
 * A saved invoice and its reports, shaped the way the book keep preview
 * shapes the entry it is about to save.
 *
 * Both are read by the same summary component, so an invoice reads back
 * exactly as it was checked before it was written. The lookup lists carry
 * only the records the invoice refers to, since they exist purely to turn
 * the ids below into names.
 */
final class BuildInvoiceSummary
{
    /**
     * @return array{
     *     invoice: array{invoice_no: string, date: string, consignee_id: int|null, tax: string, items: list<array{dimension_id: int|null, quantity: int, square_meter: string, rate: string}>},
     *     coreVeneer: array{date: string, species_id: int|null, thickness: string, thickness_observed: string, moisture_content: string},
     *     faceVeneer: array{date: string, supplier_id: int|null, species_id: int|null, thickness: string, thickness_observed: string, moisture_content: string},
     *     dimensionRows: list<array{dimension_id: int, date: string, length_observed: string, width_observed: string, thickness_observed_min: string, thickness_observed_max: string, edge_straightness_percent: string, squareness_percent: string, workmanship: string, remark: string}>,
     *     staticBending: array{dimension_id: int|null, bending_class_id: int|null, moe_along_average: string, moe_along_minimum: string, moe_across_average: string, moe_across_minimum: string, mor_along_average: string, mor_along_minimum: string, mor_across_average: string, mor_across_minimum: string},
     *     production: array{species_id: int|null, bending_class_id: int|null, date: string, moisture_content: string},
     *     productionDefaults: array{control_unit: string|null, adhesive_constituent: string, core_species: string, construction: string|null, type_grade: string, formaldehyde_content: string},
     *     recorded: array{production: bool, dimension: bool, staticBending: bool, coreVeneer: bool, faceVeneer: bool},
     *     consignees: list<array{id: int, name: string}>,
     *     dimensions: list<array{id: int, label: string}>,
     *     bendingClasses: list<array{id: int, name: string}>,
     *     coreVeneerSpecies: list<array{id: int, name: string}>,
     *     faceVeneerSpecies: list<array{id: int, name: string}>,
     *     faceVeneerSuppliers: list<array{id: int, name: string}>,
     * }
     */
    public function handle(Invoice $invoice): array
    {
        // Read one relation at a time rather than eager loaded together: a
        // report an invoice never got is absent, and only a query that can
        // come back with nothing says so.
        $production = $invoice->productionReport()
            ->with(['bendingClass:id,name', 'species:id,name'])
            ->first();
        $coreVeneer = $invoice->coreVeneerReport()->with('species:id,name')->first();
        $faceVeneer = $invoice->faceVeneerReport()
            ->with(['species:id,name', 'supplier:id,name'])
            ->first();
        $staticBending = $invoice->staticBendingReport()
            ->with(['bendingClass:id,name', 'dimension'])
            ->first();
        $dimensionReports = $invoice->dimensionReports()->with('dimension')->get();
        $items = $invoice->items()->with('dimension')->get();

        $invoice->loadMissing('consignee:id,name');

        return [
            'invoice' => [
                'invoice_no' => $invoice->invoice_no,
                'date' => $invoice->date->format('Y-m-d'),
                'consignee_id' => $invoice->consignee_id,
                'tax' => $invoice->tax,
                'items' => array_values($items
                    ->map(fn (InvoiceItem $item): array => [
                        'dimension_id' => $item->dimension_id,
                        'quantity' => $item->quantity,
                        'square_meter' => $item->square_meter,
                        'rate' => $item->rate,
                    ])
                    ->all()),
            ],
            'coreVeneer' => [
                'date' => $coreVeneer?->date->format('Y-m-d') ?? '',
                'species_id' => $coreVeneer?->species_id,
                'thickness' => (string) $coreVeneer?->thickness,
                'thickness_observed' => (string) $coreVeneer?->thickness_observed,
                'moisture_content' => (string) $coreVeneer?->moisture_content,
            ],
            'faceVeneer' => [
                'date' => $faceVeneer?->date->format('Y-m-d') ?? '',
                'supplier_id' => $faceVeneer?->supplier_id,
                'species_id' => $faceVeneer?->species_id,
                'thickness' => (string) $faceVeneer?->thickness,
                'thickness_observed' => (string) $faceVeneer?->thickness_observed,
                'moisture_content' => (string) $faceVeneer?->moisture_content,
            ],
            'dimensionRows' => array_values($dimensionReports
                ->map(fn (DimensionReport $report): array => [
                    'dimension_id' => $report->dimension_id,
                    'date' => $report->date->format('Y-m-d'),
                    'length_observed' => (string) $report->length_observed,
                    'width_observed' => (string) $report->width_observed,
                    'thickness_observed_min' => (string) $report->thickness_observed_min,
                    'thickness_observed_max' => (string) $report->thickness_observed_max,
                    'edge_straightness_percent' => (string) $report->edge_straightness_percent,
                    'squareness_percent' => (string) $report->squareness_percent,
                    'workmanship' => $report->workmanship,
                    'remark' => $report->remark,
                ])
                ->all()),
            'staticBending' => [
                'dimension_id' => $staticBending?->dimension_id,
                'bending_class_id' => $staticBending?->bending_class_id,
                'moe_along_average' => (string) $staticBending?->moe_along_average,
                'moe_along_minimum' => (string) $staticBending?->moe_along_minimum,
                'moe_across_average' => (string) $staticBending?->moe_across_average,
                'moe_across_minimum' => (string) $staticBending?->moe_across_minimum,
                'mor_along_average' => (string) $staticBending?->mor_along_average,
                'mor_along_minimum' => (string) $staticBending?->mor_along_minimum,
                'mor_across_average' => (string) $staticBending?->mor_across_average,
                'mor_across_minimum' => (string) $staticBending?->mor_across_minimum,
            ],
            'production' => [
                'species_id' => $production?->species_id,
                'bending_class_id' => $production?->bending_class_id,
                'date' => $production?->date->format('Y-m-d') ?? '',
                'moisture_content' => (string) $production?->moisture_content,
            ],
            'productionDefaults' => [
                'control_unit' => $production?->control_unit,
                'adhesive_constituent' => $production === null ? '' : $production->adhesive_constituent,
                'core_species' => $production === null ? '' : $production->core_species,
                'construction' => $production?->construction,
                'type_grade' => $production === null ? '' : $production->type_grade,
                'formaldehyde_content' => $production === null ? '' : $production->formaldehyde_content,
            ],
            // Which reports the invoice actually carries, so a section with
            // nothing behind it says so rather than reading as a failure.
            'recorded' => [
                'production' => $production !== null,
                'dimension' => $dimensionReports->isNotEmpty(),
                'staticBending' => $staticBending !== null,
                'coreVeneer' => $coreVeneer !== null,
                'faceVeneer' => $faceVeneer !== null,
            ],
            'consignees' => $this->named([$invoice->consignee]),
            'dimensions' => $this->labelled([
                ...$items->map(fn (InvoiceItem $item): ?Dimension => $item->dimension)->all(),
                ...$dimensionReports->map(fn (DimensionReport $report): ?Dimension => $report->dimension)->all(),
                $staticBending?->dimension,
            ]),
            'bendingClasses' => $this->named([
                $production?->bendingClass,
                $staticBending?->bendingClass,
            ]),
            'coreVeneerSpecies' => $this->named([$coreVeneer?->species]),
            'faceVeneerSpecies' => $this->named([
                $faceVeneer?->species,
                $production?->species,
            ]),
            'faceVeneerSuppliers' => $this->named([$faceVeneer?->supplier]),
        ];
    }

    /**
     * The id and name of every record given, dropping the ones that are not
     * there and the ones already listed. The summary looks names up by id,
     * so a list of one is all a single reference needs.
     *
     * @param  array<int, BendingClass|Consignee|Species|Supplier|null>  $records
     * @return list<array{id: int, name: string}>
     */
    private function named(array $records): array
    {
        $named = [];

        foreach ($records as $record) {
            if ($record !== null) {
                $named[$record->id] = ['id' => $record->id, 'name' => $record->name];
            }
        }

        return array_values($named);
    }

    /**
     * The id and printed label of every sheet size given, on the same terms
     * as the named lookups above.
     *
     * @param  array<int, Dimension|null>  $dimensions
     * @return list<array{id: int, label: string}>
     */
    private function labelled(array $dimensions): array
    {
        $labelled = [];

        foreach ($dimensions as $dimension) {
            if ($dimension !== null) {
                $labelled[$dimension->id] = ['id' => $dimension->id, 'label' => $dimension->label];
            }
        }

        return array_values($labelled);
    }
}
