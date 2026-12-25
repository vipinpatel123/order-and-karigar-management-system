<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseBillItem extends Model
{
    protected $fillable = [
        'purchase_bill_id',
        'customer_order_item_id',
        'karigar_job_item_id',
        'item_name',
        'metal',
        'purity',
        'qty',
        'net_wt',
        'rate',
        'making_charges',
        'line_total',
    ];

    protected $casts = [
        'net_wt' => 'decimal:3',
        'rate' => 'decimal:2',
        'making_charges' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

    public function bill(): BelongsTo
    {
        return $this->belongsTo(PurchaseBill::class, 'purchase_bill_id');
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(CustomerOrderItem::class, 'customer_order_item_id');
    }
}
