<?php

namespace App\Http\Requests;

use App\Helpers\CommonHelper;
use App\Models\CustomerOrder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreOrUpdateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('customer_name')) {
            $this->merge([
                'customer_name' => trim((string) $this->input('customer_name')),
            ]);
        }

        if ($this->has('customer_phone')) {
            $this->merge([
                'customer_phone' => trim((string) $this->input('customer_phone')),
            ]);
        }

        $stripEmptyId = static function (array $rows): array {
            return array_map(static function ($row) {
                if (! is_array($row)) {
                    return $row;
                }
                $id = $row['id'] ?? null;
                if ($id === null || $id === '' || $id === 'null' || $id === 'undefined') {
                    unset($row['id']);
                }

                return $row;
            }, $rows);
        };

        if (is_array($this->input('items'))) {
            $this->merge(['items' => $stripEmptyId($this->input('items'))]);
        }

        if (is_array($this->input('metal_entries'))) {
            $this->merge(['metal_entries' => $stripEmptyId($this->input('metal_entries'))]);
        }

        if (is_array($this->input('online_advances'))) {
            $cleanedOnline = [];
            foreach ($stripEmptyId($this->input('online_advances')) as $idx => $row) {
                if (! is_array($row)) {
                    continue;
                }
                $hasId = ! empty($row['id']);
                $amtRaw = trim((string) ($row['amount'] ?? ''));
                $refRaw = trim((string) ($row['reference_no'] ?? ''));
                $isZeroOrEmptyAmt = ($amtRaw === '' || (is_numeric($amtRaw) && (float) $amtRaw == 0.0));

                // Ignore completely empty optional payment rows, keep partially filled rows for validation
                if (! $hasId && $isZeroOrEmptyAmt && $refRaw === '') {
                    continue;
                }

                $cleanedOnline[$idx] = $row;
            }
            $this->merge(['online_advances' => $cleanedOnline]);
        }
    }

    public function rules(): array
    {
        $isEdit = $this->isMethod('PUT') || $this->isMethod('PATCH');
        $orderParam = $this->route('order');
        $orderId = $orderParam instanceof CustomerOrder ? $orderParam->id : (int) $orderParam;
        $allowedMetals = implode(',', array_keys(CommonHelper::METAL_MASTERS));

        $itemIdRules = $isEdit && $orderId > 0
            ? ['nullable', 'integer', Rule::exists('customer_order_items', 'id')->where('customer_order_id', $orderId)]
            : ['nullable', 'integer', 'prohibited'];

        $advanceIdRules = $isEdit && $orderId > 0
            ? ['nullable', 'integer', Rule::exists('order_advances', 'id')->where('customer_order_id', $orderId)]
            : ['nullable', 'integer', 'prohibited'];

        return [
            'submission_token' => ['nullable', 'string', 'max:100'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'customer_name' => ['required_without:customer_id', 'nullable', 'string', 'max:255', 'regex:/\S/', 'not_regex:/<[^>]*>/'],
            'customer_phone' => ['required_without:customer_id', 'nullable', 'regex:/^[6-9]\d{9}$/'],
            'customer_address' => ['nullable', 'string', 'max:500'],
            'order_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:order_date'],
            'action_type' => ['nullable', 'in:draft,submit,create_and_print,urgent'],
            'is_urgent' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'other_charges' => ['nullable', 'numeric', 'min:0'],
            'cash_advance' => ['nullable', 'numeric', 'min:0'],
            'online_advances' => ['nullable', 'array'],
            'online_advances.*.id' => $advanceIdRules,
            'online_advances.*.amount' => ['nullable', 'required_with:online_advances.*.reference_no', 'numeric', 'min:0'],
            'online_advances.*.payment_mode' => ['nullable', 'string', 'max:120'],
            'online_advances.*.reference_no' => ['nullable', 'string', 'max:100'],
            'removed_attachment_ids' => ['nullable', 'array'],
            'removed_attachment_ids.*' => ['integer'],
            'metal_advance_wt' => ['nullable', 'numeric', 'min:0'],
            'metal_advance_type' => ['nullable', 'in:Gold,Silver'],
            'metal_advances' => ['nullable', 'array'],
            'metal_advances.*.metal_sub_type' => ['nullable', 'in:Kacha,Pakka,Old Jewellery,Fine'],
            'metal_advances.*.jewellery_type' => ['nullable', 'string', 'max:100'],
            'metal_advances.*.gross_wt' => ['nullable', 'numeric', 'min:0'],
            'metal_advances.*.net_wt' => ['nullable', 'numeric', 'min:0'],
            'metal_advances.*.tunch' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'metal_advances.*.rate' => ['nullable', 'numeric', 'min:0'],
            'metal_entries' => ['nullable', 'array'],
            'metal_entries.*.id' => $advanceIdRules,
            'metal_entries.*.metal' => ['required_with:metal_entries', 'in:Gold,Silver'],
            'metal_entries.*.metal_sub_type' => ['nullable', 'in:Kacha,Pakka,Jewellery,Old Jewellery,Fine'],
            'metal_entries.*.jewellery_type' => ['nullable', 'string', 'max:100'],
            'metal_entries.*.gross_wt' => ['required_with:metal_entries', 'numeric', 'min:0'],
            'metal_entries.*.net_wt' => ['required_with:metal_entries', 'numeric', 'min:0'],
            'metal_entries.*.tunch' => ['required_with:metal_entries', 'numeric', 'min:0', 'max:100'],
            'metal_entries.*.rate' => ['required_with:metal_entries', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => $itemIdRules,
            'items.*.metal' => ['required', "in:{$allowedMetals}"],
            'items.*.carat' => ['required_if:items.*.metal,Gold', 'nullable', 'string', 'max:20'],
            'items.*.purity_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'items.*.gold_rate' => ['nullable', 'numeric', 'min:0'],
            'items.*.jewellery_type' => ['nullable', 'string', 'max:100'],
            'items.*.item_name' => ['nullable', 'string', 'max:255'],
            'items.*.size' => ['nullable', 'string', 'max:50'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.item_remark' => ['nullable', 'string', 'max:500'],
            'items.*.gross_wt' => ['required', 'numeric', 'min:0'],
            'items.*.less_wt' => ['nullable', 'numeric', 'min:0'],
            'items.*.wastage_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.making_charges' => ['nullable', 'numeric', 'min:0'],
            'items.*.making_unit' => ['required', 'in:per_gram,per_piece,fixed'],
            'items.*.labour_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'items.*.images' => ['nullable', 'array'],
            'items.*.images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'items.*.voices' => ['nullable', 'array'],
            'items.*.voices.*' => ['file', 'extensions:mp3,wav,m4a,webm,ogg', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_name.required_without' => 'Customer name is required.',
            'customer_name.not_regex' => 'Customer name cannot contain HTML tags.',
            'customer_phone.required_without' => 'Please enter a valid 10-digit mobile number.',
            'customer_phone.regex' => 'Please enter a valid 10-digit mobile number.',
            'due_date.after_or_equal' => 'Delivery date cannot be before order date.',
            'other_charges.min' => 'Please enter a valid amount.',
            'cash_advance.min' => 'Please enter a valid amount.',
            'online_advances.*.amount.min' => 'Please enter a valid amount.',
            'metal_advances.*.tunch.max' => 'Tunch cannot exceed 100%.',
            'metal_advances.*.tunch.min' => 'Tunch cannot be negative.',
            'metal_advances.*.gross_wt.min' => 'Weight cannot be negative.',
            'metal_advances.*.net_wt.min' => 'Weight cannot be negative.',
            'metal_advances.*.rate.min' => 'Please enter a valid metal rate.',
            'metal_entries.*.tunch.max' => 'Tunch cannot exceed 100%.',
            'metal_entries.*.tunch.min' => 'Tunch cannot be negative.',
            'metal_entries.*.gross_wt.min' => 'Weight cannot be negative.',
            'metal_entries.*.net_wt.min' => 'Weight cannot be negative.',
            'metal_entries.*.rate.min' => 'Please enter a valid metal rate.',
            'items.*.metal.in' => 'Please select a valid metal.',
            'items.*.purity_pct.max' => 'Purity cannot exceed 100%.',
            'items.*.purity_pct.min' => 'Purity cannot be negative.',
            'items.*.wastage_pct.max' => 'Wastage % cannot exceed 100%.',
            'items.*.qty.min' => 'Quantity must be greater than zero.',
            'items.*.qty.integer' => 'Quantity must be a whole number.',
            'items.*.gross_wt.min' => 'Weight cannot be negative.',
            'items.*.less_wt.min' => 'Weight cannot be negative.',
            'items.*.gold_rate.min' => 'Please enter a valid amount.',
            'items.*.making_charges.min' => 'Please enter a valid amount.',
            'items.*.labour_amount.min' => 'Please enter a valid amount.',
            'items.*.images.*.mimes' => 'Only JPG, JPEG, PNG and WEBP images are allowed.',
            'items.*.images.*.max' => 'Each design image must not exceed 5 MB.',
            'items.*.voices.*.extensions' => 'Only MP3, WAV, M4A and WEBM audio files are allowed.',
            'items.*.voices.*.max' => 'Each voice recording must not exceed 10 MB.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            foreach ($this->input('items', []) as $idx => $item) {
                $metal = $item['metal'] ?? '';
                $carat = trim((string) ($item['carat'] ?? ''));
                if ($metal === 'Gold' && ! isset(CommonHelper::METAL_MASTERS['Gold']['carats'][$carat])) {
                    $validator->errors()->add("items.{$idx}.carat", "Invalid carat '{$carat}' for {$metal}.");
                } elseif ($metal !== 'Silver' && $carat !== '' && ! isset(CommonHelper::METAL_MASTERS[$metal]['carats'][$carat])) {
                    $validator->errors()->add("items.{$idx}.carat", "Invalid carat '{$carat}' for {$metal}.");
                }

                $gross = (float) ($item['gross_wt'] ?? 0);
                $less = (float) ($item['less_wt'] ?? 0);
                if ($less > $gross) {
                    $validator->errors()->add("items.{$idx}.less_wt", 'Less weight cannot exceed gross weight.');
                }
            }

            foreach (['gold', 'silver'] as $mKey) {
                $m = $this->input("metal_advances.{$mKey}", []);
                $gross = (float) ($m['gross_wt'] ?? 0);
                $net = (float) ($m['net_wt'] ?? 0);
                if ($gross > 0 && $net > $gross) {
                    $validator->errors()->add("metal_advances.{$mKey}.net_wt", 'Net weight cannot exceed gross weight.');
                }
            }

            foreach ($this->input('metal_entries', []) as $idx => $entry) {
                $gross = (float) ($entry['gross_wt'] ?? 0);
                $net = (float) ($entry['net_wt'] ?? 0);
                if ($gross > 0 && $net > $gross) {
                    $validator->errors()->add("metal_entries.{$idx}.net_wt", 'Net weight cannot exceed gross weight.');
                }
            }

            foreach ($this->input('online_advances', []) as $idx => $online) {
                $ref = trim((string) ($online['reference_no'] ?? ''));
                $amt = (float) ($online['amount'] ?? 0);
                $mode = trim((string) ($online['payment_mode'] ?? ''));
                if ($ref !== '' && $amt <= 0) {
                    $validator->errors()->add("online_advances.{$idx}.amount", 'Please enter an online advance amount greater than 0.');
                }
                if ($amt > 0 && $mode === '') {
                    $validator->errors()->add("online_advances.{$idx}.payment_mode", 'Please select a valid bank account.');
                }
            }
        });
    }
}
