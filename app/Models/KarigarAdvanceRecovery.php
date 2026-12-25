<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KarigarAdvanceRecovery extends Model
{
    protected $fillable = [
        'recovery_no',
        'karigar_advance_voucher_id',
        'karigar_id',
        'karigar_job_id',
        'recovery_date',
        'amount',
        'recovery_method',
        'payment_mode',
        'bank_account_id',
        'reference_no',
        'remarks',
    ];

    protected $casts = [
        'recovery_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(KarigarAdvanceVoucher::class, 'karigar_advance_voucher_id');
    }

    public function karigar(): BelongsTo
    {
        return $this->belongsTo(Karigar::class);
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(KarigarJob::class, 'karigar_job_id');
    }
}
