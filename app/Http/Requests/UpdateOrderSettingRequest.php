<?php

namespace App\Http\Requests;

use App\Services\OrderSettingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateOrderSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $boolFields = [
            'show_shop_header', 'show_order_remark', 'show_advance_balance', 'show_signature_lines',
            'show_urgent_tag', 'show_logo', 'remove_logo', 'remove_signature', 'remove_watermark',
            'show_terms', 'show_declaration', 'show_customer_signature', 'show_authorised_signature',
            'show_cash_due', 'show_gold_due', 'show_silver_due', 'show_advance_breakdown',
        ];

        $merged = [];
        foreach ($boolFields as $f) {
            if ($this->has($f)) {
                $merged[$f] = filter_var($this->input($f), FILTER_VALIDATE_BOOLEAN);
            }
        }

        if ($this->has('shop_phone')) {
            $merged['shop_phone'] = trim((string) $this->input('shop_phone'));
        }
        if ($this->has('order_prefix')) {
            $merged['order_prefix'] = strtoupper(trim((string) $this->input('order_prefix')));
        }
        if ($this->has('shop_tagline')) {
            $merged['shop_tagline'] = preg_replace('/\s+/', ' ', trim((string) $this->input('shop_tagline'))) ?? '';
        }

        $this->merge($merged);
    }

    public function rules(): array
    {
        $allowedCols = implode(',', array_keys(OrderSettingService::ALL_COLUMNS));
        $maxCols = $this->input('default_format') === 'thermal' ? 6 : 12;

        return [
            'default_format' => ['required', 'in:a4,thermal'],
            'status_formats' => ['nullable', 'array'],
            'status_formats.*' => ['required', 'in:default,a4,thermal'],
            'receipt_title' => ['required', 'string', 'max:100'],
            'show_shop_header' => ['boolean'],
            'show_order_remark' => ['boolean'],
            'show_advance_balance' => ['boolean'],
            'show_signature_lines' => ['boolean'],
            'show_urgent_tag' => ['boolean'],
            'enabled_columns' => ['required', 'array', 'min:1', "max:{$maxCols}"],
            'enabled_columns.*' => ['string', "in:{$allowedCols}"],

            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,svg,webp', 'max:2048'],
            'logo_demo' => ['nullable', 'in:gold_ring,monogram,diamond'],
            'remove_logo' => ['boolean'],
            'show_logo' => ['boolean'],

            'signature' => ['nullable', 'file', 'mimes:png,jpg,jpeg,svg,webp', 'max:2048'],
            'signature_demo' => ['nullable', 'in:signature,round_seal'],
            'remove_signature' => ['boolean'],

            'watermark' => ['nullable', 'file', 'mimes:png,jpg,jpeg,svg,webp', 'max:2048'],
            'watermark_demo' => ['nullable', 'in:gold_ring,monogram,diamond'],
            'remove_watermark' => ['boolean'],
            'watermark_opacity' => ['nullable', 'integer', 'min:1', 'max:100'],

            'shop_name' => ['nullable', 'string', 'max:150'],
            'shop_tagline' => ['nullable', 'string', 'max:120'],
            'shop_address' => ['nullable', 'string', 'max:255'],
            'shop_phone' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'shop_email' => ['nullable', 'email', 'max:150'],
            'shop_gstin' => ['nullable', 'string', 'max:30'],
            'header_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'footer_text' => ['nullable', 'string', 'max:255'],

            'numbering_mode' => ['nullable', 'in:numeric,simple,financial_year'],
            'order_prefix' => ['required_unless:numbering_mode,numeric', 'nullable', 'string', 'max:20', 'regex:/^[A-Z0-9]+$/'],
            'number_padding' => ['required', 'integer', 'min:3', 'max:6'],
            'next_order_number' => ['required', 'integer', 'min:1'],
            'number_separator' => ['nullable', 'string', 'max:5'],
            'fy_format' => ['nullable', 'in:full,short'],

            'terms_conditions' => ['nullable'],
            'declaration_text' => ['nullable', 'string', 'max:255'],
            'due_balance_format' => ['nullable', 'in:both,metal_only,rupee_only'],
            'show_terms' => ['boolean'],
            'show_declaration' => ['boolean'],
            'show_customer_signature' => ['boolean'],
            'show_authorised_signature' => ['boolean'],
            'show_cash_due' => ['boolean'],
            'show_gold_due' => ['boolean'],
            'show_silver_due' => ['boolean'],
            'show_advance_breakdown' => ['boolean'],
            'thank_you_message' => ['nullable', 'string', 'max:255'],
            'security_mpin' => ['required', 'digits:4'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $tagline = trim((string) $this->input('shop_tagline', ''));
            if ($tagline !== '') {
                $words = preg_split('/\s+/', $tagline) ?: [];
                if (count($words) > 5) {
                    $validator->errors()->add('shop_tagline', 'Shop tagline must not exceed 5 words.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'enabled_columns.required' => 'Please enable at least one receipt column.',
            'enabled_columns.min' => 'Please enable at least one receipt column.',
            'enabled_columns.max' => 'Selected column count exceeds the limit for this receipt format.',
            'shop_phone.regex' => 'Please enter a valid 10-digit mobile number.',
            'order_prefix.regex' => 'Order prefix may only contain letters and numbers.',
            'security_mpin.required' => 'Please enter your 4-digit Security MPIN.',
            'security_mpin.digits' => 'Security MPIN must be exactly 4 digits.',
        ];
    }
}
