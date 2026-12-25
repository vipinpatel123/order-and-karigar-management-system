<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateKarigarSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'security_mpin' => ['required', 'digits:4'],

            // 1. General Settings
            'default_cd_purity' => ['required', 'numeric', 'in:99.5,99.50,99.9,99.90,99.99'],
            'default_stock_source' => ['required', 'in:bullion,kacha'],
            'default_delivery_days' => ['required', 'integer', 'min:0', 'max:365'],
            'deduct_shop_stock_default' => ['nullable', 'boolean'],

            // 2. Job & Voucher Numbering
            'job_prefix' => ['required', 'string', 'max:10', 'alpha_dash'],
            'voucher_prefix' => ['required', 'string', 'max:10', 'alpha_dash'],
            'recovery_prefix' => ['required', 'string', 'max:10', 'alpha_dash'],
            'number_padding' => ['required', 'integer', 'min:2', 'max:8'],

            // 3. PDF & Print Settings
            'print_formats' => ['nullable', 'array'],
            'print_fields' => ['nullable', 'array'],

            // 4. Logo & Branding / Terms
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'signature' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'seal' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_signature' => ['nullable', 'boolean'],
            'remove_seal' => ['nullable', 'boolean'],
            'terms_work_issue' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
