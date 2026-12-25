<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmDeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'deliver_qty' => ['required', 'integer', 'min:1'],
            'delivery_date' => ['required', 'date'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'deliver_qty.min' => 'Quantity must be greater than zero.',
        ];
    }
}
