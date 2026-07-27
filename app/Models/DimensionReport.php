<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\DimensionReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'invoice_id', 'dimension_id', 'date', 'length_observed', 'width_observed',
    'thickness_observed_min', 'thickness_observed_max', 'edge_straightness_percent',
    'squareness_percent', 'workmanship', 'remark',
])]
final class DimensionReport extends Model
{
    /** @use HasFactory<DimensionReportFactory> */
    use HasFactory;

    /**
     * The invoice this dimension report belongs to.
     *
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * The sheet size these measurements were taken from.
     *
     * @return BelongsTo<Dimension, $this>
     */
    public function dimension(): BelongsTo
    {
        return $this->belongsTo(Dimension::class);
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
            'length_observed' => 'decimal:2',
            'width_observed' => 'decimal:2',
            'thickness_observed_min' => 'decimal:2',
            'thickness_observed_max' => 'decimal:2',
            'edge_straightness_percent' => 'decimal:2',
            'squareness_percent' => 'decimal:2',
        ];
    }
}
