<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Scale;
use Database\Factories\LicenseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['company_id', 'qc_user_id', 'standard_id', 'bending_class_id', 'cml_number', 'name', 'invoice_number_pattern', 'granted_at', 'scale', 'expires_at'])]
final class License extends Model
{
    /** @use HasFactory<LicenseFactory> */
    use HasFactory;

    /**
     * The company this license belongs to.
     *
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * The Indian Standard this license is issued under.
     *
     * @return BelongsTo<Standard, $this>
     */
    public function standard(): BelongsTo
    {
        return $this->belongsTo(Standard::class);
    }

    /**
     * The bending class whose pass values apply to this license.
     *
     * @return BelongsTo<BendingClass, $this>
     */
    public function bendingClass(): BelongsTo
    {
        return $this->belongsTo(BendingClass::class);
    }

    /**
     * The brand names covered by this license.
     *
     * @return HasMany<Brand, $this>
     */
    public function brands(): HasMany
    {
        return $this->hasMany(Brand::class);
    }

    /**
     * The static bending strength reports recorded for this license.
     *
     * @return HasMany<StaticBendingReport, $this>
     */
    public function staticBendingReports(): HasMany
    {
        return $this->hasMany(StaticBendingReport::class);
    }

    /**
     * The quality controller assigned to this license.
     *
     * @return BelongsTo<User, $this>
     */
    public function qualityController(): BelongsTo
    {
        return $this->belongsTo(User::class, 'qc_user_id');
    }

    /**
     * The invoices recorded against this license.
     *
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * The next invoice number to suggest for this license, derived from
     * the pattern (e.g. "APB-X") and the highest number already used.
     * Null when the license has no invoice number pattern.
     */
    public function nextInvoiceNumber(): ?string
    {
        $pattern = $this->invoice_number_pattern;

        if ($pattern === null || ! str_contains($pattern, 'X')) {
            return null;
        }

        [$prefix, $suffix] = explode('X', $pattern, 2);

        $highest = $this->invoices()
            ->pluck('invoice_no')
            ->map(fn (mixed $invoiceNo): ?int => is_string($invoiceNo)
                ? $this->invoiceSequence($invoiceNo, $prefix, $suffix)
                : null)
            ->filter(fn (?int $sequence): bool => $sequence !== null)
            ->max();

        return $prefix.((is_int($highest) ? $highest : 0) + 1).$suffix;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'granted_at' => 'date',
            'scale' => Scale::class,
            'expires_at' => 'datetime',
        ];
    }

    /**
     * The sequential number embedded in an invoice number that matches the
     * pattern's prefix and suffix, or null when it does not match.
     */
    private function invoiceSequence(string $invoiceNo, string $prefix, string $suffix): ?int
    {
        if (! str_starts_with($invoiceNo, $prefix) || ! str_ends_with($invoiceNo, $suffix)) {
            return null;
        }

        $middle = mb_substr($invoiceNo, mb_strlen($prefix), mb_strlen($invoiceNo) - mb_strlen($prefix) - mb_strlen($suffix));

        return $middle !== '' && ctype_digit($middle) ? (int) $middle : null;
    }
}
