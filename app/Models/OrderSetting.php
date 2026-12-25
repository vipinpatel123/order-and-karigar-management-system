<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderSetting extends Model
{
    protected $hidden = [
        'security_mpin_hash',
    ];

    protected $fillable = [
        'default_format',
        'status_formats',
        'receipt_title',
        'show_shop_header',
        'show_order_remark',
        'show_advance_balance',
        'show_signature_lines',
        'show_urgent_tag',
        'enabled_columns',
        'logo_path',
        'logo_demo',
        'signature_path',
        'signature_demo',
        'watermark_path',
        'watermark_demo',
        'watermark_opacity',
        'show_logo',
        'shop_name',
        'shop_tagline',
        'shop_address',
        'shop_phone',
        'shop_email',
        'shop_gstin',
        'header_color',
        'footer_text',
        'order_prefix',
        'numbering_mode',
        'number_padding',
        'next_order_number',
        'number_separator',
        'fy_format',
        'terms_conditions',
        'declaration_text',
        'show_terms',
        'show_declaration',
        'show_customer_signature',
        'show_authorised_signature',
        'show_cash_due',
        'show_gold_due',
        'show_silver_due',
        'due_balance_format',
        'show_advance_breakdown',
        'thank_you_message',
        'security_mpin_hash',
    ];

    protected $casts = [
        'status_formats' => 'array',
        'enabled_columns' => 'array',
        'terms_conditions' => 'array',
        'show_shop_header' => 'boolean',
        'show_order_remark' => 'boolean',
        'show_advance_balance' => 'boolean',
        'show_signature_lines' => 'boolean',
        'show_urgent_tag' => 'boolean',
        'show_logo' => 'boolean',
        'show_terms' => 'boolean',
        'show_declaration' => 'boolean',
        'show_customer_signature' => 'boolean',
        'show_authorised_signature' => 'boolean',
        'show_cash_due' => 'boolean',
        'show_gold_due' => 'boolean',
        'show_silver_due' => 'boolean',
        'show_advance_breakdown' => 'boolean',
        'number_padding' => 'integer',
        'next_order_number' => 'integer',
        'watermark_opacity' => 'integer',
    ];
}
