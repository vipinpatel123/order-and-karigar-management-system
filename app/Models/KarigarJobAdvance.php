<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KarigarJobAdvance extends Model
{
    protected $fillable = [
        'karigar_job_id',
        'payment_mode',
        'bank_account_id',
        'bank_name',
        'reference_no',
        'metal_type',
        'jewellery_type',
        'gross_wt',
        'net_wt',
        'tunch_pct',
        'fine_wt',
        'rate_per_gm',
        'amount',
        'remarks',
    ];

    protected $casts = [
        'gross_wt' => 'decimal:3',
        'net_wt' => 'decimal:3',
        'tunch_pct' => 'decimal:3',
        'fine_wt' => 'decimal:3',
        'rate_per_gm' => 'decimal:2',
        'amount' => 'decimal:2',
    ];

    public function job(): BelongsTo
    {
        return $this->belongsTo(KarigarJob::class, 'karigar_job_id');
    }
}
