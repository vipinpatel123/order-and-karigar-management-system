<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KarigarLedgerEntry extends Model
{
    protected $fillable = [
        'karigar_id',
        'karigar_job_id',
        'entry_type',
        'metal',
        'gross_wt',
        'fine_wt',
        'cash_amount',
        'direction',
        'entry_date',
        'unique_key',
        'remarks',
    ];

    protected $casts = [
        'gross_wt' => 'decimal:3',
        'fine_wt' => 'decimal:3',
        'cash_amount' => 'decimal:2',
        'entry_date' => 'date',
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
