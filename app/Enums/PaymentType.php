<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentType: string
{
    case CASH = 'cash';
    case ONLINE = 'online';
    case GOLD = 'gold';
    case SILVER = 'silver';
}
