<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItemAttachment extends Model
{
    protected $fillable = [
        'customer_order_item_id',
        'attachment_type',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
        'duration_sec',
    ];

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(CustomerOrderItem::class, 'customer_order_item_id');
    }
}
