<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ToleranceUnit;
use App\Enums\DimensionAttribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Database\Factories\DimensionToleranceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

#[Fillable([
    'standard_id', 'attribute', 'lower_tolerance', 'upper_tolerance', 'unit',
    'min_thickness_mm', 'max_thickness_mm',
])]
final class DimensionTolerance extends Model
{
    /** @use HasFactory<DimensionToleranceFactory> */
    use HasFactory;

    /**
     * The standard whose tolerance table this row comes from.
     *
     * @return BelongsTo<Standard, $this>
     */
    public function standard(): BelongsTo
    {
        return $this->belongsTo(Standard::class);
    }

    /**
     * Limit the query to the rows covering the given board thickness, which
     * only narrows anything for thickness itself.
     *
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopeForThickness(Builder $query, float $thickness): Builder
    {
        return $query
            ->where('min_thickness_mm', '<=', $thickness)
            ->where(fn (Builder $band): Builder => $band
                ->whereNull('max_thickness_mm')
                ->orWhere('max_thickness_mm', '>', $thickness));
    }

    /**
     * The range a measurement has to fall inside to pass, given the value it
     * is measured against: the nominal length, width or thickness of the
     * board for those dimensions, and the length of the edge for squareness
     * and edge straightness.
     *
     * A row with no lower tolerance states a maximum, so anything from zero
     * up to that limit passes; every other row is the nominal value give or
     * take its two tolerances.
     *
     * @return array{float, float}
     */
    public function allowedRange(float $reference): array
    {
        $upper = $this->toleranceAmount($this->upper_tolerance, $reference);

        if ($this->lower_tolerance === null) {
            return [0.0, $upper];
        }

        $lower = $this->toleranceAmount($this->lower_tolerance, $reference);

        return [$reference + $lower, $reference + $upper];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attribute' => DimensionAttribute::class,
            'unit' => ToleranceUnit::class,
            'lower_tolerance' => 'float',
            'upper_tolerance' => 'float',
            'min_thickness_mm' => 'float',
            'max_thickness_mm' => 'float',
        ];
    }

    /**
     * A tolerance as a number of millimetres, resolving percentages against
     * the dimension they are measured on.
     */
    private function toleranceAmount(float $tolerance, float $reference): float
    {
        return $this->unit === ToleranceUnit::Percent
            ? $reference * $tolerance / 100
            : $tolerance;
    }
}
