<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryItem extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'sku',
        'customer_order_item_id',
        'karigar_job_item_id',
        'item_name',
        'metal',
        'purity',
        'qty',
        'gross_wt',
        'net_wt',
        'fine_wt',
        'status',
    ];

    protected $casts = [
        'gross_wt' => 'decimal:3',
        'net_wt' => 'decimal:3',
        'fine_wt' => 'decimal:3',
    ];

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
