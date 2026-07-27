<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The colors an organisation, company or license can be given, shown as the
 * tinted letter chip in the header breadcrumb. The matching tints live in
 * `resources/js/lib/chipColors.js`.
 */
enum ChipColor: string
{
    case Purple = 'purple';
    case Indigo = 'indigo';
    case Blue = 'blue';
    case Teal = 'teal';
    case Green = 'green';
    case Amber = 'amber';
    case Orange = 'orange';
    case Red = 'red';
    case Pink = 'pink';
    case Slate = 'slate';
}
