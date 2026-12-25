<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreKarigarAdvanceRecoveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'recovery_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'recovery_method' => ['required', 'in:labour_deduction,cash,bank'],
            'payment_mode' => ['nullable', 'in:Cash,Bank,UPI'],
            'karigar_job_id' => ['nullable', 'integer', 'exists:karigar_jobs,id'],
            'bank_account_id' => ['required_if:recovery_method,bank', 'nullable', 'integer', 'exists:bank_accounts,id'],
            'reference_no' => ['nullable', 'string', 'max:120'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ];
    }
}
