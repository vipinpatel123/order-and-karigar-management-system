<?php

declare(strict_types=1);

namespace App\Enums;

enum MakingUnit: string
{
    case PER_GRAM = 'per_gram';
    case PER_PIECE = 'per_piece';
    case FIXED = 'fixed';
}
