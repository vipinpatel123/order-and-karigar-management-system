<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'address',
        'notes',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(CustomerOrder::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(CustomerLedgerEntry::class);
    }

    /**
     * Compute live customer balances from ledger entries (credit - debit).
     *
     * @return array{cash: float, gold: float, silver: float}
     */
    public function balances(): array
    {
        $row = $this->ledgerEntries()
            ->selectRaw('COALESCE(SUM(cash_credit - cash_debit), 0) as cash_bal')
            ->selectRaw('COALESCE(SUM(gold_credit - gold_debit), 0) as gold_bal')
            ->selectRaw('COALESCE(SUM(silver_credit - silver_debit), 0) as silver_bal')
            ->first();

        return [
            'cash' => round((float) ($row->cash_bal ?? 0), 2),
            'gold' => round((float) ($row->gold_bal ?? 0), 3),
            'silver' => round((float) ($row->silver_bal ?? 0), 3),
        ];
    }
}
