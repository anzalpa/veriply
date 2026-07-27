<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Database\Factories\BendingClassFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

#[Fillable(['name', 'moe_min_average', 'moe_min_individual', 'mor_min_average', 'mor_min_individual'])]
final class BendingClass extends Model
{
    /** @use HasFactory<BendingClassFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'moe_min_average' => 'decimal:2',
            'moe_min_individual' => 'decimal:2',
            'mor_min_average' => 'decimal:2',
            'mor_min_individual' => 'decimal:2',
        ];
    }
}
