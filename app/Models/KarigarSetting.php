<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KarigarSetting extends Model
{
    protected $fillable = [
        'shop_id',
        'default_metal',
        'default_stock_source',
        'default_delivery_days',
        'deduct_shop_stock_default',
        'show_karigar_mobile',
        'enable_order_linking',
        'default_work_jobs_view',
        'default_per_page',
        'default_cd_purity',
        'default_tunch_pct',
        'default_wastage_pct',
        'weight_precision',
        'default_settlement_cd_purity',
        'show_gold_formulas',
        'display_actual_gold_loss',
        'display_agreed_wastage',
        'display_gold_give_take',
        'numbering_config',
        'print_formats',
        'print_fields',
        'shop_name',
        'shop_address',
        'shop_phone',
        'shop_tagline',
        'logo_path',
        'signature_path',
        'seal_path',
        'watermark_path',
        'watermark_opacity',
        'default_advance_type',
        'default_payment_mode',
        'default_bank_account_id',
        'default_recovery_method',
        'show_voucher_recovery_history',
        'show_outstanding_advance',
        'show_gold_settlement_balance',
        'show_labour_settlement_details',
        'require_settlement_remarks',
        'terms_work_issue',
        'terms_work_receipt',
        'terms_gold_settlement',
        'terms_advance_voucher',
    ];

    protected $casts = [
        'deduct_shop_stock_default' => 'boolean',
        'show_karigar_mobile' => 'boolean',
        'enable_order_linking' => 'boolean',
        'default_cd_purity' => 'decimal:2',
        'default_tunch_pct' => 'decimal:2',
        'default_wastage_pct' => 'decimal:2',
        'default_settlement_cd_purity' => 'decimal:2',
        'show_gold_formulas' => 'boolean',
        'display_actual_gold_loss' => 'boolean',
        'display_agreed_wastage' => 'boolean',
        'display_gold_give_take' => 'boolean',
        'numbering_config' => 'array',
        'print_formats' => 'array',
        'print_fields' => 'array',
        'show_voucher_recovery_history' => 'boolean',
        'show_outstanding_advance' => 'boolean',
        'show_gold_settlement_balance' => 'boolean',
        'show_labour_settlement_details' => 'boolean',
        'require_settlement_remarks' => 'boolean',
    ];
}
