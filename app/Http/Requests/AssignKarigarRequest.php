<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AssignKarigarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'karigar_id' => ['nullable', 'exists:karigars,id'],
            'new_karigar_name' => ['nullable', 'string', 'max:255', 'regex:/\S/'],
            'new_karigar_phone' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'assign_qty' => ['required', 'integer', 'min:1'],
            'issued_gold_wt' => ['required', 'numeric', 'min:0'],
            'issue_date' => ['required', 'date'],
            'expected_completion_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'labour_rate' => ['nullable', 'numeric', 'min:0'],
            'labour_type' => ['nullable', 'in:per_gram,per_piece,fixed'],
            'total_labour_amount' => ['nullable', 'numeric', 'min:0'],
            'labour_details' => ['nullable', 'string', 'max:255'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'new_karigar_phone.regex' => 'Please enter a valid 10-digit mobile number.',
            'assign_qty.min' => 'Quantity must be greater than zero.',
            'issued_gold_wt.min' => 'Weight cannot be negative.',
            'expected_completion_date.after_or_equal' => 'Expected completion date cannot be before issue date.',
        ];
    }
}
