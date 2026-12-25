<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Models\CustomerOrder;
use App\Models\User;

class CustomerOrderPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function create(?User $user): bool
    {
        return true;
    }

    public function update(?User $user, CustomerOrder $order): bool
    {
        $status = OrderStatus::tryFrom($order->status);

        return $status ? $status->isEditable() : true;
    }

    public function delete(?User $user, CustomerOrder $order): bool
    {
        return ! $order->karigarJobs()->exists()
            && ! $order->items()->where(fn ($q) => $q->where('purchased_qty', '>', 0)->orWhere('sold_qty', '>', 0))->exists();
    }

    public function restore(?User $user, CustomerOrder $order): bool
    {
        return $order->trashed();
    }
}
