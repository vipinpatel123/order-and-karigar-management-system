<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerLedgerEntry extends Model
{
    protected $fillable = [
        'customer_id',
        'customer_order_id',
        'entry_date',
        'payment_type',
        'cash_credit',
        'cash_debit',
        'gold_credit',
        'gold_debit',
        'silver_credit',
        'silver_debit',
        'payment_mode',
        'reference_no',
        'narration',
        'unique_key',
    ];

    protected $casts = [
        'entry_date' => 'date',
        'cash_credit' => 'decimal:2',
        'cash_debit' => 'decimal:2',
        'gold_credit' => 'decimal:3',
        'gold_debit' => 'decimal:3',
        'silver_credit' => 'decimal:3',
        'silver_debit' => 'decimal:3',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(CustomerOrder::class, 'customer_order_id');
    }
}
