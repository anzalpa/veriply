<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['company_id', 'license_id', 'consignee_id', 'date', 'invoice_no', 'quantity', 'square_meter', 'amount', 'tax', 'grand_total', 'path'])]
final class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory;

    /**
     * The company this invoice was uploaded for.
     *
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * The license this invoice was recorded against.
     *
     * @return BelongsTo<License, $this>
     */
    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }

    /**
     * The consignee the goods on this invoice were shipped to.
     *
     * @return BelongsTo<Consignee, $this>
     */
    public function consignee(): BelongsTo
    {
        return $this->belongsTo(Consignee::class);
    }

    /**
     * The line items parsed from this invoice.
     *
     * @return HasMany<InvoiceItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    /**
     * The production report recorded against this invoice.
     *
     * @return HasOne<ProductionReport, $this>
     */
    public function productionReport(): HasOne
    {
        return $this->hasOne(ProductionReport::class);
    }

    /**
     * The core veneer report recorded against this invoice.
     *
     * @return HasOne<CoreVeneerReport, $this>
     */
    public function coreVeneerReport(): HasOne
    {
        return $this->hasOne(CoreVeneerReport::class);
    }

    /**
     * The face veneer report recorded against this invoice.
     *
     * @return HasOne<FaceVeneerReport, $this>
     */
    public function faceVeneerReport(): HasOne
    {
        return $this->hasOne(FaceVeneerReport::class);
    }

    /**
     * The static bending report recorded against this invoice.
     *
     * @return HasOne<StaticBendingReport, $this>
     */
    public function staticBendingReport(): HasOne
    {
        return $this->hasOne(StaticBendingReport::class);
    }

    /**
     * The dimension reports recorded against this invoice, one per sheet
     * size sold on it.
     *
     * @return HasMany<DimensionReport, $this>
     */
    public function dimensionReports(): HasMany
    {
        return $this->hasMany(DimensionReport::class);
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
            'quantity' => 'integer',
            'square_meter' => 'decimal:4',
            'amount' => 'decimal:2',
            'tax' => 'decimal:2',
            'grand_total' => 'decimal:2',
        ];
    }
}
