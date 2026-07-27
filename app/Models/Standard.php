<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\StandardFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

#[Fillable(['code', 'name'])]
final class Standard extends Model
{
    /** @use HasFactory<StandardFactory> */
    use HasFactory;

    /**
     * The tolerances this standard puts on the dimensions of a finished
     * board.
     *
     * @return HasMany<DimensionTolerance, $this>
     */
    public function dimensionTolerances(): HasMany
    {
        return $this->hasMany(DimensionTolerance::class);
    }
}
