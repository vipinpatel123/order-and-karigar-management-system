<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderAdvance extends Model
{
    protected $fillable = [
        'customer_order_id',
        'customer_id',
        'payment_type',
        'amount',
        'metal_wt',
        'payment_mode',
        'metal_sub_type',
        'jewellery_type',
        'gross_wt',
        'net_wt',
        'tunch',
        'rate',
        'reference_no',
        'payment_date',
        'narration',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'metal_wt' => 'decimal:3',
        'gross_wt' => 'decimal:3',
        'net_wt' => 'decimal:3',
        'tunch' => 'decimal:3',
        'rate' => 'decimal:2',
        'payment_date' => 'date',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(CustomerOrder::class, 'customer_order_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
