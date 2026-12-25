<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderStatus: string
{
    case DRAFT = 'draft';
    case NEW = 'new';
    case KARIGAR_WORK = 'karigar_work';
    case PURCHASE_PENDING = 'purchase_pending';
    case READY_FOR_SALE = 'ready_for_sale';
    case DELIVERY_COMPLETED = 'delivery_completed';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::NEW => 'New',
            self::KARIGAR_WORK => 'Karigar Work',
            self::PURCHASE_PENDING => 'Purchase Pending',
            self::READY_FOR_SALE => 'Ready for Sale',
            self::DELIVERY_COMPLETED => 'Delivered',
        };
    }

    public function isEditable(): bool
    {
        return in_array($this, [self::DRAFT, self::NEW], true);
    }
}
