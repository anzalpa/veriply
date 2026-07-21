<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\CoreVeneerReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['invoice_id', 'species_id', 'date', 'thickness', 'thickness_observed', 'moisture_content', 'passed'])]
final class CoreVeneerReport extends Model
{
    /** @use HasFactory<CoreVeneerReportFactory> */
    use HasFactory;

    /**
     * The invoice this core veneer report belongs to.
     *
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * The species tested for the core veneer.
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
