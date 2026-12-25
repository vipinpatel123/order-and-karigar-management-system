<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Helpers\CommonHelper;
use Illuminate\Foundation\Http\FormRequest;

class StoreDirectKarigarJobRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('karigar_phone')) {
            $this->merge([
                'karigar_phone' => CommonHelper::normalizeIndianPhone((string) $this->input('karigar_phone')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'karigar_id' => ['nullable', 'integer', 'exists:karigars,id'],
            'karigar_name' => ['required_without:karigar_id', 'nullable', 'string', 'max:255'],
            'karigar_phone' => ['required_without:karigar_id', 'nullable', 'regex:/^[6-9][0-9]{9}$/'],
            'issue_date' => ['required', 'date'],
            'expected_completion_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'stock_source' => ['nullable', 'in:bullion,kacha'],
            'deduct_from_stock' => ['nullable', 'boolean'],
            'is_urgent' => ['nullable', 'boolean'],
            'other_charges' => ['nullable', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string', 'max:1000'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.customer_order_item_id' => ['nullable', 'integer', 'exists:customer_order_items,id'],
            'items.*.metal' => ['required', 'in:Gold,Silver'],
            'items.*.carat' => ['nullable', 'string', 'max:20'],
            'items.*.purity' => ['nullable', 'string', 'max:30'],
            'items.*.purity_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'items.*.cd_purity' => ['nullable', 'numeric', 'in:99.5,99.50,99.9,99.90,99.99'],
            'items.*.metal_rate' => ['nullable', 'numeric', 'min:0'],
            'items.*.jewellery_type' => ['nullable', 'string', 'max:100'],
            'items.*.item_name' => ['required', 'string', 'max:255'],
            'items.*.size' => ['nullable', 'string', 'max:50'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.gross_wt' => ['required', 'numeric', 'min:0.001'],
            'items.*.less_wt' => ['nullable', 'numeric', 'min:0'],
            'items.*.stone_wt' => ['nullable', 'numeric', 'min:0'],
            'items.*.wastage_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.making_charges' => ['nullable', 'numeric', 'min:0'],
            'items.*.making_unit' => ['nullable', 'in:per_gram,per_piece,fixed'],
            'items.*.labour_charges' => ['nullable', 'numeric', 'min:0'],
            'items.*.remarks' => ['nullable', 'string', 'max:500'],

            'cash_advance' => ['nullable', 'numeric', 'min:0'],
            'online_advances' => ['nullable', 'array'],
            'online_advances.*.id' => ['nullable', 'integer'],
            'online_advances.*.bank_account_id' => ['nullable', 'integer'],
            'online_advances.*.bank_name' => ['nullable', 'string', 'max:120'],
            'online_advances.*.reference_no' => ['nullable', 'string', 'max:100'],
            'online_advances.*.amount' => ['nullable', 'numeric', 'min:0'],

            'metal_advances' => ['nullable', 'array'],
            'metal_advances.*.id' => ['nullable', 'integer'],
            'metal_advances.*.metal' => ['required', 'in:Gold,Silver'],
            'metal_advances.*.metal_type' => ['nullable', 'string', 'max:30'],
            'metal_advances.*.jewellery_type' => ['nullable', 'string', 'max:100'],
            'metal_advances.*.gross_wt' => ['required', 'numeric', 'min:0.001'],
            'metal_advances.*.net_wt' => ['required', 'numeric', 'min:0.001'],
            'metal_advances.*.tunch_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'metal_advances.*.rate_per_gm' => ['nullable', 'numeric', 'min:0'],

            'images' => ['nullable', 'array'],
            'images.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'voices' => ['nullable', 'array'],
            'voices.*' => ['file', 'mimes:mp3,wav,m4a,webm,ogg', 'max:10240'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            foreach ($this->input('items', []) as $idx => $it) {
                $gross = (float) ($it['gross_wt'] ?? 0);
                $less = (float) ($it['less_wt'] ?? 0);
                $stone = (float) ($it['stone_wt'] ?? 0);
                if (($less + $stone) > $gross) {
                    $v->errors()->add("items.{$idx}.gross_wt", 'Total deductions (Less + Stone weight) cannot exceed Gross weight.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'karigar_phone.regex' => 'Enter a valid 10-digit Indian mobile number starting with 6, 7, 8, or 9.',
            'expected_completion_date.after_or_equal' => 'Expected completion date must be on or after the issue date.',
        ];
    }
}
