<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KarigarLabourPayment extends Model
{
    protected $fillable = [
        'payment_no',
        'karigar_id',
        'karigar_job_id',
        'payment_date',
        'calc_basis',
        'total_labour',
        'other_charges',
        'advance_recovery',
        'net_payable',
        'paid_amount',
        'payment_mode',
        'bank_account_id',
        'reference_no',
        'remarks',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'total_labour' => 'decimal:2',
        'other_charges' => 'decimal:2',
        'advance_recovery' => 'decimal:2',
        'net_payable' => 'decimal:2',
        'paid_amount' => 'decimal:2',
    ];

    public function karigar(): BelongsTo
    {
        return $this->belongsTo(Karigar::class);
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(KarigarJob::class, 'karigar_job_id');
    }
}
