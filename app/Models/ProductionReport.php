<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ProductionReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'invoice_id',
    'license_id',
    'bending_class_id',
    'species_id',
    'sequence',
    'control_unit',
    'date',
    'adhesive_constituent',
    'core_species',
    'construction',
    'moisture_content',
    'glue_adhesion_passed',
    'squareness_passed',
    'inspected',
    'passed',
    'rejected',
    'type_grade',
    'formaldehyde_content',
])]
final class ProductionReport extends Model
{
    /** @use HasFactory<ProductionReportFactory> */
    use HasFactory;

    /**
     * The invoice this report was recorded against.
     *
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * The license this report was recorded against.
     *
     * @return BelongsTo<License, $this>
     */
    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }

    /**
     * The bending class the license was graded at, or null when the
     * license names none.
     *
     * @return BelongsTo<BendingClass, $this>
     */
    public function bendingClass(): BelongsTo
    {
        return $this->belongsTo(BendingClass::class);
    }

    /**
     * The face veneer species of the boards pressed, or null when the
     * report names none.
     *
     * @return BelongsTo<Species, $this>
     */
    public function species(): BelongsTo
    {
        return $this->belongsTo(Species::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'sequence' => 'integer',
            'moisture_content' => 'decimal:2',
            'glue_adhesion_passed' => 'boolean',
            'squareness_passed' => 'boolean',
            'inspected' => 'integer',
            'passed' => 'integer',
            'rejected' => 'integer',
        ];
    }
}
