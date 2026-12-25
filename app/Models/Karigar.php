<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Karigar extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'alternate_phone',
        'specialty',
        'address',
        'remarks',
        'default_wastage_pct',
        'cash_balance',
        'gold_balance',
        'silver_balance',
        'is_active',
    ];

    protected $casts = [
        'default_wastage_pct' => 'decimal:3',
        'cash_balance' => 'decimal:2',
        'gold_balance' => 'decimal:3',
        'silver_balance' => 'decimal:3',
        'is_active' => 'boolean',
    ];

    public function orderItems(): HasMany
    {
        return $this->hasMany(CustomerOrderItem::class);
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(KarigarJob::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(KarigarLedgerEntry::class);
    }

    public function goldSettlements(): HasMany
    {
        return $this->hasMany(KarigarGoldSettlement::class);
    }

    public function advanceVouchers(): HasMany
    {
        return $this->hasMany(KarigarAdvanceVoucher::class);
    }

    public function labourPayments(): HasMany
    {
        return $this->hasMany(KarigarLabourPayment::class);
    }
}
