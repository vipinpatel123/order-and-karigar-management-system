<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreKarigarGoldSettlementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'settlement_date' => ['required', 'date'],
            'cd_purity' => ['required', 'numeric', 'min:1', 'max:100'],
            'agreed_wastage_wt' => ['nullable', 'numeric', 'min:0'],
            'settlement_mode' => ['required', 'in:metal,cash,both'],
            'cash_equivalent' => ['nullable', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
