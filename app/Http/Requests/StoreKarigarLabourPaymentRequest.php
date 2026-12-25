<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreKarigarLabourPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'payment_date' => ['required', 'date'],
            'calc_basis' => ['required', 'in:per_piece,per_gram,fixed'],
            'total_labour' => ['required', 'numeric', 'min:0'],
            'other_charges' => ['nullable', 'numeric', 'min:0'],
            'advance_recovery' => ['nullable', 'numeric', 'min:0'],
            'voucher_id' => ['nullable', 'integer', 'exists:karigar_advance_vouchers,id'],
            'paid_amount' => ['required', 'numeric', 'min:0'],
            'payment_mode' => ['required', 'in:Cash,Bank,UPI'],
            'bank_account_id' => ['required_if:payment_mode,Bank,UPI', 'nullable', 'integer', 'exists:bank_accounts,id'],
            'reference_no' => ['nullable', 'string', 'max:120'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ];
    }
}
