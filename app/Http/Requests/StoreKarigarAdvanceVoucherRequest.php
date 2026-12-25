<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreKarigarAdvanceVoucherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'karigar_id' => ['required', 'integer', 'exists:karigars,id'],
            'karigar_job_id' => ['nullable', 'integer', 'exists:karigar_jobs,id'],
            'voucher_date' => ['required', 'date'],
            'voucher_type' => ['required', 'in:regular_advance,emergency_fund'],
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_mode' => ['required', 'in:Cash,Bank,UPI'],
            'bank_account_id' => ['required_if:payment_mode,Bank,UPI', 'nullable', 'integer', 'exists:bank_accounts,id'],
            'payment_reference' => ['nullable', 'string', 'max:120'],
            'narration' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'bank_account_id.required_if' => 'Bank account is mandatory for Bank or UPI payments.',
            'narration.required' => 'Narration is mandatory for advance vouchers.',
        ];
    }
}
