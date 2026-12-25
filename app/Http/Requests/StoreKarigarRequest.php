<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Helpers\CommonHelper;
use Illuminate\Foundation\Http\FormRequest;

class StoreKarigarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('phone')) {
            $this->merge(['phone' => CommonHelper::normalizeIndianPhone((string) $this->input('phone'))]);
        }
        if ($this->filled('alternate_phone')) {
            $this->merge(['alternate_phone' => CommonHelper::normalizeIndianPhone((string) $this->input('alternate_phone'))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'regex:/^[6-9][0-9]{9}$/', 'unique:karigars,phone'],
            'alternate_phone' => ['nullable', 'regex:/^[6-9][0-9]{9}$/'],
            'specialty' => ['nullable', 'string', 'max:255'],
            'default_wastage_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid 10-digit Indian mobile number starting with 6, 7, 8, or 9.',
            'phone.unique' => 'This mobile number is already registered with an existing Karigar.',
            'alternate_phone.regex' => 'Alternate mobile must be a valid 10-digit Indian mobile number.',
        ];
    }
}
