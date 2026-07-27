<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The dimensions of a finished plywood board that carry a tolerance, as
 * listed in IS 303 Table 3 (clause 8.4).
 */
enum DimensionAttribute: string
{
    case Length = 'length';
    case Width = 'width';
    case Thickness = 'thickness';
    case Squareness = 'squareness';
    case EdgeStraightness = 'edge_straightness';
}
