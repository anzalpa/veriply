<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\StandardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'name'])]
final class Standard extends Model
{
    /** @use HasFactory<StandardFactory> */
    use HasFactory;
}
