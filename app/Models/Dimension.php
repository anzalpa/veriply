<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Database\Factories\DimensionFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

#[Fillable(['length_mm', 'width_mm', 'thickness_mm'])]
final class Dimension extends Model
{
    /** @use HasFactory<DimensionFactory> */
    use HasFactory;

    /**
     * A human-readable label such as "2440 × 1220 × 18 mm".
     *
     * @return Attribute<non-falsy-string, never>
     */
    protected function label(): Attribute
    {
        return Attribute::get(
            fn (): string => sprintf(
                '%d × %d × %s mm',
                $this->length_mm,
                $this->width_mm,
                (float) $this->thickness_mm,
            ),
        );
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'thickness_mm' => 'decimal:1',
        ];
    }
}
