<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReceiveWorkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'karigar_job_id' => ['required', 'exists:karigar_jobs,id'],
            'received_qty' => ['required', 'integer', 'min:1'],
            'gross_wt' => ['required', 'numeric', 'min:0.001'],
            'stone_wt' => ['required', 'numeric', 'min:0'],
            'tunch' => ['required', 'numeric', 'min:0', 'max:100'],
            'wastage_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'cd_purity' => ['required', 'numeric', 'min:0.001', 'max:100'],
            'labour_amount' => ['required', 'numeric', 'min:0'],
            'receipt_date' => ['required', 'date'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'received_qty.min' => 'Quantity must be greater than zero.',
            'tunch.max' => 'Tunch cannot exceed 100%.',
            'wastage_pct.max' => 'Wastage % cannot exceed 100%.',
            'cd_purity.max' => 'CD Purity cannot exceed 100%.',
            'labour_amount.min' => 'Please enter a valid amount.',
        ];
    }
}
