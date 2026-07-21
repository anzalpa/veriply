<?php

declare(strict_types=1);

namespace App\Enums;

enum Scale: string
{
    case Micro = 'micro';
    case Small = 'small';
    case Medium = 'medium';
    case LargeScale = 'large-scale';

    /**
     * A human-readable label for the scale.
     */
    public function label(): string
    {
        return match ($this) {
            self::Micro => 'Micro',
            self::Small => 'Small',
            self::Medium => 'Medium',
            self::LargeScale => 'Large scale',
        };
    }
}
