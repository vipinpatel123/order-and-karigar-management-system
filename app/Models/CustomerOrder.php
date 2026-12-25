<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomerOrder extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'order_no',
        'customer_id',
        'order_date',
        'due_date',
        'status',
        'is_draft',
        'is_urgent',
        'notes',
        'other_charges',
        'total_amount',
        'paid_amount',
        'balance_due',
        'is_estimate',
    ];

    protected $casts = [
        'order_date' => 'date',
        'due_date' => 'date',
        'is_draft' => 'boolean',
        'is_urgent' => 'boolean',
        'is_estimate' => 'boolean',
        'other_charges' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'balance_due' => 'decimal:2',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(CustomerOrderItem::class);
    }

    public function advances(): HasMany
    {
        return $this->hasMany(OrderAdvance::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(CustomerLedgerEntry::class);
    }

    public function karigarJobs(): HasMany
    {
        return $this->hasMany(KarigarJob::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(OrderDelivery::class);
    }

    public function syncStatusFromItems(): void
    {
        if ($this->is_draft) {
            return;
        }

        $items = $this->items()->get();
        if ($items->isEmpty()) {
            return;
        }

        if ($items->every(fn (CustomerOrderItem $item) => $item->status === 'delivery_completed')) {
            $this->update(['status' => 'delivery_completed']);

            return;
        }

        if ($items->contains(fn (CustomerOrderItem $item) => $item->status === 'ready_for_sale' || $item->availableForSaleQty() > 0 || $item->remainingDeliveryQty() > 0)) {
            $this->update(['status' => 'ready_for_sale']);

            return;
        }

        if ($items->contains(fn (CustomerOrderItem $item) => $item->status === 'purchase_pending' || ($item->received_qty > 0 && $item->remainingPurchaseQty() > 0))) {
            $this->update(['status' => 'purchase_pending']);

            return;
        }

        if ($items->contains(fn (CustomerOrderItem $item) => $item->status === 'karigar_work' || $item->assigned_qty > 0)) {
            $this->update(['status' => 'karigar_work']);

            return;
        }

        $this->update(['status' => 'new']);
    }
}
