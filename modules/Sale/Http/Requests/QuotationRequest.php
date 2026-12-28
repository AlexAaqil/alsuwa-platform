<?php

namespace Modules\Sale\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Sale\Enums\QuotationStatus;

class QuotationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $quotation = $this->route('quotation');
        $isUpdate = $quotation !== null;

        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'company_id' => ['nullable', 'integer', 'exists:companies,id'],
            'lead_id' => ['nullable', 'integer', 'exists:leads,id'],
            'issue_date' => ['required', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'currency' => ['required', 'string', 'size:3'],
            'notes' => ['nullable', 'string'],
            'terms' => ['nullable', 'string'],
            // status is not user-editable directly on create/update — see status transitions
            'status' => $isUpdate ? ['prohibited'] : ['nullable', Rule::in([QuotationStatus::Draft->value])],
        ];
    }

    public function messages(): array
    {
        return [
            'valid_until.after_or_equal' => 'Valid until must be on or after the issue date.',
            'status.prohibited' => 'Use the status action buttons to change a quotation’s status.',
        ];
    }
}