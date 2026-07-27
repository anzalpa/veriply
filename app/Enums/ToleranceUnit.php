<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * How a tolerance is expressed: a flat number of millimetres, or a
 * percentage of the dimension it is measured against.
 */
enum ToleranceUnit: string
{
    case Millimetre = 'mm';
    case Percent = 'percent';
}
