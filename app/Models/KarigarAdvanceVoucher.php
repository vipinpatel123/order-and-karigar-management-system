<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class KarigarAdvanceVoucher extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'voucher_no',
        'karigar_id',
        'karigar_job_id',
        'voucher_date',
        'voucher_type',
        'amount',
        'recovered_amount',
        'outstanding_amount',
        'recovery_status',
        'payment_mode',
        'bank_account_id',
        'payment_reference',
        'narration',
    ];

    protected $casts = [
        'voucher_date' => 'date',
        'amount' => 'decimal:2',
        'recovered_amount' => 'decimal:2',
        'outstanding_amount' => 'decimal:2',
    ];

    public function karigar(): BelongsTo
    {
        return $this->belongsTo(Karigar::class);
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(KarigarJob::class, 'karigar_job_id');
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class, 'bank_account_id');
    }

    public function recoveries(): HasMany
    {
        return $this->hasMany(KarigarAdvanceRecovery::class, 'karigar_advance_voucher_id');
    }
}
