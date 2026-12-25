<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class KarigarJobAttachment extends Model
{
    protected $fillable = [
        'karigar_job_id',
        'karigar_job_item_id',
        'attachment_type',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
        'duration_seconds',
    ];

    protected $appends = ['url'];

    public function job(): BelongsTo
    {
        return $this->belongsTo(KarigarJob::class, 'karigar_job_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(KarigarJobItem::class, 'karigar_job_item_id');
    }

    public function getUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->file_path);
    }
}
