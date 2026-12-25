<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PurchaseBill extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'bill_no',
        'customer_order_id',
        'karigar_job_id',
        'karigar_id',
        'karigar_job_no',
        'supplier_name',
        'bill_date',
        'subtotal',
        'gst_amount',
        'discount',
        'total_amount',
        'paid_amount',
        'payment_mode',
        'notes',
    ];

    protected $casts = [
        'bill_date' => 'date',
        'subtotal' => 'decimal:2',
        'gst_amount' => 'decimal:2',
        'discount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseBillItem::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(CustomerOrder::class, 'customer_order_id');
    }

    public function karigar(): BelongsTo
    {
        return $this->belongsTo(Karigar::class);
    }
}
