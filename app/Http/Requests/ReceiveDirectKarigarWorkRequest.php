<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReceiveDirectKarigarWorkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'karigar_job_item_id' => ['required', 'integer', 'exists:karigar_job_items,id'],
            'received_qty' => ['required', 'integer', 'min:1'],
            'gross_wt' => ['required', 'numeric', 'min:0.001'],
            'stone_wt' => ['nullable', 'numeric', 'min:0'],
            'tunch' => ['required', 'numeric', 'min:0', 'max:100'],
            'wastage_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'cd_purity' => ['nullable', 'numeric', 'min:1', 'max:100'],
            'unused_metal_wt' => ['nullable', 'numeric', 'min:0'],
            'scrap_wt' => ['nullable', 'numeric', 'min:0'],
            'labour_amount' => ['nullable', 'numeric', 'min:0'],
            'receipt_date' => ['required', 'date'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ];
    }
}
