<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KarigarMaterialIssue extends Model
{
    protected $fillable = [
        'karigar_job_id',
        'issue_type',
        'material_name',
        'gross_wt',
        'purity',
        'fine_wt',
        'issue_date',
        'remarks',
    ];

    protected $casts = [
        'gross_wt' => 'decimal:3',
        'purity' => 'decimal:3',
        'fine_wt' => 'decimal:3',
        'issue_date' => 'date',
    ];

    public function karigarJob(): BelongsTo
    {
        return $this->belongsTo(KarigarJob::class);
    }
}
