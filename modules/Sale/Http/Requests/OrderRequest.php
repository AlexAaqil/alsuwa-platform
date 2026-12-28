<?php

namespace Modules\Sale\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Sale\Enums\OrderStatus;

class OrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isUpdate = $this->route('order') !== null;

        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'company_id' => ['nullable', 'integer', 'exists:companies,id'],
            'lead_id' => ['nullable', 'integer', 'exists:leads,id'],
            'order_date' => ['required', 'date'],
            'expected_delivery' => ['nullable', 'date', 'after_or_equal:order_date'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'currency' => ['required', 'string', 'size:3'],
            'notes' => ['nullable', 'string'],
            'terms' => ['nullable', 'string'],
            'status' => $isUpdate ? ['prohibited'] : ['nullable', Rule::in([OrderStatus::Pending->value])],
        ];
    }

    public function messages(): array
    {
        return [
            'expected_delivery.after_or_equal' => 'Expected delivery must be on or after the order date.',
            'status.prohibited' => 'Use the status action buttons to change an order’s status.',
        ];
    }
}