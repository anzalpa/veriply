<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\StaticBendingReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'license_id',
    'invoice_id',
    'dimension_id',
    'bending_class_id',
    'moe_along_average',
    'moe_along_minimum',
    'moe_across_average',
    'moe_across_minimum',
    'mor_along_average',
    'mor_along_minimum',
    'mor_across_average',
    'mor_across_minimum',
])]
final class StaticBendingReport extends Model
{
    /** @use HasFactory<StaticBendingReportFactory> */
    use HasFactory;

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
     * The invoice this report was recorded against, or null when it was
     * recorded straight against the license.
     *
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * The sheet size tested, or null when the report names none.
     *
     * @return BelongsTo<Dimension, $this>
     */
    public function dimension(): BelongsTo
    {
        return $this->belongsTo(Dimension::class);
    }

    /**
     * The bending class whose pass values apply to this report.
     *
     * @return BelongsTo<BendingClass, $this>
     */
    public function bendingClass(): BelongsTo
    {
        return $this->belongsTo(BendingClass::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'moe_along_average' => 'decimal:2',
            'moe_along_minimum' => 'decimal:2',
            'moe_across_average' => 'decimal:2',
            'moe_across_minimum' => 'decimal:2',
            'mor_along_average' => 'decimal:2',
            'mor_along_minimum' => 'decimal:2',
            'mor_across_average' => 'decimal:2',
            'mor_across_minimum' => 'decimal:2',
        ];
    }
}
