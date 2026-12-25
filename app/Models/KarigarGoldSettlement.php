<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KarigarGoldSettlement extends Model
{
    protected $fillable = [
        'settlement_no',
        'karigar_id',
        'karigar_job_id',
        'settlement_date',
        'issued_fine_wt',
        'finished_fine_wt',
        'unused_fine_wt',
        'scrap_fine_wt',
        'actual_gold_loss',
        'agreed_wastage_wt',
        'excess_or_shortage_wt',
        'direction',
        'cd_purity',
        'cd_wt',
        'cash_equivalent',
        'settlement_mode',
        'remarks',
    ];

    protected $casts = [
        'settlement_date' => 'date',
        'issued_fine_wt' => 'decimal:3',
        'finished_fine_wt' => 'decimal:3',
        'unused_fine_wt' => 'decimal:3',
        'scrap_fine_wt' => 'decimal:3',
        'actual_gold_loss' => 'decimal:3',
        'agreed_wastage_wt' => 'decimal:3',
        'excess_or_shortage_wt' => 'decimal:3',
        'cd_purity' => 'decimal:3',
        'cd_wt' => 'decimal:3',
        'cash_equivalent' => 'decimal:2',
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
