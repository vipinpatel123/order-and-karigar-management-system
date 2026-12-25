<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankAccount extends Model
{
    protected $fillable = [
        'bank_name',
        'account_number',
        'ifsc_code',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
