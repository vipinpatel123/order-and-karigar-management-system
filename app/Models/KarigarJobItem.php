<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KarigarJobItem extends Model
{
    protected $fillable = [
        'karigar_job_id',
        'customer_order_item_id',
        'metal',
        'carat',
        'purity',
        'purity_pct',
        'metal_rate',
        'jewellery_type',
        'item_name',
        'size',
        'qty',
        'received_qty',
        'purchased_qty',
        'sold_qty',
        'gross_wt',
        'less_wt',
        'stone_wt',
        'wastage_wt',
        'wastage_pct',
        'net_wt',
        'fine_wt',
        'cd_purity',
        'cd_wt',
        'making_charges',
        'making_unit',
        'labour_charges',
        'item_total',
        'remarks',
        'purchase_bill_id',
        'sell_bill_id',
    ];

    protected $casts = [
        'purity_pct' => 'decimal:3',
        'metal_rate' => 'decimal:2',
        'gross_wt' => 'decimal:3',
        'less_wt' => 'decimal:3',
        'stone_wt' => 'decimal:3',
        'wastage_wt' => 'decimal:3',
        'wastage_pct' => 'decimal:3',
        'net_wt' => 'decimal:3',
        'fine_wt' => 'decimal:3',
        'cd_purity' => 'decimal:3',
        'cd_wt' => 'decimal:3',
        'making_charges' => 'decimal:2',
        'labour_charges' => 'decimal:2',
        'item_total' => 'decimal:2',
    ];

    public function job(): BelongsTo
    {
        return $this->belongsTo(KarigarJob::class, 'karigar_job_id');
    }

    public function customerOrderItem(): BelongsTo
    {
        return $this->belongsTo(CustomerOrderItem::class, 'customer_order_item_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(KarigarJobAttachment::class, 'karigar_job_item_id');
    }

    public function workReceipts(): HasMany
    {
        return $this->hasMany(KarigarWorkReceipt::class, 'karigar_job_item_id');
    }

    public function remainingReceiveQty(): int
    {
        return max(0, (int) $this->qty - (int) $this->received_qty);
    }

    public function remainingPurchaseQty(): int
    {
        return max(0, (int) $this->received_qty - (int) $this->purchased_qty);
    }

    public function availableForSaleQty(): int
    {
        return max(0, (int) $this->purchased_qty - (int) $this->sold_qty);
    }
}
