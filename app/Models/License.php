<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Scale;
use App\Enums\ChipColor;
use Database\Factories\LicenseFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

#[Fillable(['company_id', 'qc_user_id', 'standard_id', 'bending_class_id', 'cml_number', 'name', 'color', 'invoice_number_pattern', 'granted_at', 'scale', 'expires_at'])]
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
     * The production reports recorded for this license.
     *
     * @return HasMany<ProductionReport, $this>
     */
    public function productionReports(): HasMany
    {
        return $this->hasMany(ProductionReport::class);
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
     * The control unit number a production report of this license takes
     * at the given running number: the company's initials followed by the
     * number, e.g. "APB/01".
     */
    public function controlUnitFor(int $sequence): string
    {
        $company = $this->company()->firstOrFail();

        return $company->initials().'/'.mb_str_pad((string) $sequence, 2, '0', STR_PAD_LEFT);
    }

    /**
     * The control unit number the next production report of this license
     * will take, shown while the report is being entered.
     */
    public function nextControlUnit(): string
    {
        /** @var int|null $highest */
        $highest = $this->productionReports()->max('sequence');

        return $this->controlUnitFor(($highest ?? 0) + 1);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'color' => ChipColor::class,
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
