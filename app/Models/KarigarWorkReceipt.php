<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KarigarWorkReceipt extends Model
{
    protected $fillable = [
        'receipt_no',
        'karigar_job_id',
        'karigar_job_item_id',
        'received_qty',
        'gross_wt',
        'stone_wt',
        'net_wt',
        'tunch',
        'wastage_pct',
        'wastage_wt',
        'cd_purity',
        'cd_wt',
        'fine_wt',
        'unused_metal_wt',
        'unused_metal_fine',
        'scrap_wt',
        'scrap_fine',
        'labour_amount',
        'receipt_date',
        'remarks',
    ];

    protected $casts = [
        'gross_wt' => 'decimal:3',
        'stone_wt' => 'decimal:3',
        'net_wt' => 'decimal:3',
        'tunch' => 'decimal:3',
        'wastage_pct' => 'decimal:3',
        'wastage_wt' => 'decimal:3',
        'cd_purity' => 'decimal:3',
        'cd_wt' => 'decimal:3',
        'fine_wt' => 'decimal:3',
        'unused_metal_wt' => 'decimal:3',
        'unused_metal_fine' => 'decimal:3',
        'scrap_wt' => 'decimal:3',
        'scrap_fine' => 'decimal:3',
        'labour_amount' => 'decimal:2',
        'receipt_date' => 'date',
    ];

    public function karigarJob(): BelongsTo
    {
        return $this->belongsTo(KarigarJob::class);
    }
}
