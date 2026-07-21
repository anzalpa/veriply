<?php

declare(strict_types=1);

namespace App\Enums;

enum SupplierType: string
{
    case Resin = 'resin';
    case FaceVeneer = 'face_veneer';

    /**
     * Get a human-readable label for the supplier type.
     */
    public function label(): string
    {
        return match ($this) {
            self::Resin => 'Resin Supplier',
            self::FaceVeneer => 'Face Veneer Supplier',
        };
    }
}
