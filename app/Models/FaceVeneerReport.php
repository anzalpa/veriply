<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\FaceVeneerReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['invoice_id', 'supplier_id', 'species_id', 'date', 'thickness', 'thickness_observed', 'moisture_content', 'passed'])]
final class FaceVeneerReport extends Model
{
    /** @use HasFactory<FaceVeneerReportFactory> */
    use HasFactory;

    /**
     * The invoice this face veneer report belongs to.
     *
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * The supplier that provided the face veneer.
     *
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * The species tested for the face veneer.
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
            'thickness' => 'decimal:2',
            'thickness_observed' => 'decimal:2',
            'moisture_content' => 'decimal:2',
            'passed' => 'boolean',
        ];
    }
}
