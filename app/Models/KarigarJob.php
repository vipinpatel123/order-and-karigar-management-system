<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class KarigarJob extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'job_no',
        'job_source',
        'is_urgent',
        'customer_order_id',
        'customer_order_item_id',
        'karigar_id',
        'assigned_qty',
        'received_qty',
        'purchased_qty',
        'sold_qty',
        'issued_wt',
        'issue_date',
        'expected_completion_date',
        'labour_details',
        'other_charges',
        'total_labour_amount',
        'labour_paid_amount',
        'total_amount',
        'cash_advance',
        'online_advance',
        'gold_advance_gm',
        'silver_advance_gm',
        'total_paid',
        'remarks',
        'status',
        'gold_settled',
        'labour_settled',
    ];

    protected $casts = [
        'is_urgent' => 'boolean',
        'gold_settled' => 'boolean',
        'labour_settled' => 'boolean',
        'issued_wt' => 'decimal:3',
        'other_charges' => 'decimal:2',
        'total_labour_amount' => 'decimal:2',
        'labour_paid_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'cash_advance' => 'decimal:2',
        'online_advance' => 'decimal:2',
        'gold_advance_gm' => 'decimal:3',
        'silver_advance_gm' => 'decimal:3',
        'total_paid' => 'decimal:2',
        'issue_date' => 'date',
        'expected_completion_date' => 'date',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(CustomerOrder::class, 'customer_order_id');
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(CustomerOrderItem::class, 'customer_order_item_id');
    }

    public function karigar(): BelongsTo
    {
        return $this->belongsTo(Karigar::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(KarigarJobItem::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(KarigarJobAttachment::class);
    }

    public function advances(): HasMany
    {
        return $this->hasMany(KarigarJobAdvance::class);
    }

    public function materialIssues(): HasMany
    {
        return $this->hasMany(KarigarMaterialIssue::class);
    }

    public function workReceipts(): HasMany
    {
        return $this->hasMany(KarigarWorkReceipt::class);
    }

    public function purchaseBills(): HasMany
    {
        return $this->hasMany(PurchaseBill::class, 'karigar_job_id');
    }

    public function sellBills(): HasMany
    {
        return $this->hasMany(SellBill::class, 'karigar_job_id');
    }

    public function goldSettlements(): HasMany
    {
        return $this->hasMany(KarigarGoldSettlement::class, 'karigar_job_id');
    }

    public function labourPayments(): HasMany
    {
        return $this->hasMany(KarigarLabourPayment::class, 'karigar_job_id');
    }

    public function advanceVouchers(): HasMany
    {
        return $this->hasMany(KarigarAdvanceVoucher::class, 'karigar_job_id');
    }

    public function remainingQty(): int
    {
        return max(0, (int) $this->assigned_qty - (int) $this->received_qty);
    }

    public function remainingPurchaseQty(): int
    {
        return max(0, (int) $this->received_qty - (int) $this->purchased_qty);
    }

    public function availableForSaleQty(): int
    {
        return max(0, (int) $this->purchased_qty - (int) $this->sold_qty);
    }

    public function syncDirectStatusFromItems(): void
    {
        if ($this->job_source !== 'direct') {
            return;
        }

        $items = $this->items()->get();
        if ($items->isEmpty()) {
            return;
        }

        $totalQty = (int) $items->sum('qty');
        $receivedQty = (int) $items->sum('received_qty');
        $purchasedQty = (int) $items->sum('purchased_qty');
        $soldQty = (int) $items->sum('sold_qty');

        if ($totalQty > 0 && $soldQty >= $totalQty) {
            $status = 'completed';
        } elseif ($purchasedQty > $soldQty) {
            $status = 'ready_for_sale';
        } elseif ($receivedQty > $purchasedQty) {
            $status = 'purchase_pending';
        } else {
            $status = 'karigar_work';
        }

        $this->update([
            'assigned_qty' => $totalQty,
            'received_qty' => $receivedQty,
            'purchased_qty' => $purchasedQty,
            'sold_qty' => $soldQty,
            'status' => $status,
        ]);
    }
}
