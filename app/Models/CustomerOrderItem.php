<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomerOrderItem extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'customer_order_id',
        'item_name',
        'category',
        'metal',
        'carat',
        'purity',
        'purity_pct',
        'gold_rate',
        'jewellery_type',
        'size',
        'item_remark',
        'expected_wt',
        'gross_wt',
        'less_wt',
        'wastage_pct',
        'net_wt',
        'fine_wt',
        'min_wt',
        'max_wt',
        'qty',
        'assigned_qty',
        'received_qty',
        'purchased_qty',
        'sold_qty',
        'delivered_qty',
        'karigar_id',
        'karigar_job_no',
        'issued_gold_wt',
        'received_wt',
        'wastage_wt',
        'making_charges',
        'making_unit',
        'labour_amount',
        'rate',
        'estimated_amount',
        'photo_path',
        'voice_note_path',
        'purchase_bill_id',
        'sell_bill_id',
        'status',
    ];

    protected $casts = [
        'purity_pct' => 'decimal:3',
        'gold_rate' => 'decimal:2',
        'expected_wt' => 'decimal:3',
        'gross_wt' => 'decimal:3',
        'less_wt' => 'decimal:3',
        'wastage_pct' => 'decimal:3',
        'net_wt' => 'decimal:3',
        'fine_wt' => 'decimal:3',
        'min_wt' => 'decimal:3',
        'max_wt' => 'decimal:3',
        'issued_gold_wt' => 'decimal:3',
        'received_wt' => 'decimal:3',
        'wastage_wt' => 'decimal:3',
        'making_charges' => 'decimal:2',
        'labour_amount' => 'decimal:2',
        'rate' => 'decimal:2',
        'estimated_amount' => 'decimal:2',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(CustomerOrder::class, 'customer_order_id');
    }

    public function karigar(): BelongsTo
    {
        return $this->belongsTo(Karigar::class);
    }

    public function karigarJobs(): HasMany
    {
        return $this->hasMany(KarigarJob::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(OrderDelivery::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(OrderItemAttachment::class);
    }

    public function remainingAssignableQty(): int
    {
        return max(0, (int) $this->qty - (int) $this->assigned_qty);
    }

    public function remainingPurchaseQty(): int
    {
        return max(0, (int) $this->received_qty - (int) $this->purchased_qty);
    }

    public function availableForSaleQty(): int
    {
        return max(0, (int) $this->purchased_qty - (int) $this->sold_qty);
    }

    public function remainingDeliveryQty(): int
    {
        return max(0, (int) $this->sold_qty - (int) $this->delivered_qty);
    }
}
