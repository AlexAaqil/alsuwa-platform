<?php

namespace Modules\CRM\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\CRM\Enums\LeadSource;
use Modules\CRM\Enums\LeadStage;

class LeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $lead = $this->route('lead');
        $leadId = $lead?->id;

        return [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'email' => [
                'nullable', 'email', 'max:255',
                Rule::unique('leads', 'email')->ignore($leadId),
            ],
            'phone' => ['nullable', 'string', 'max:50'],
            'mobile' => ['nullable', 'string', 'max:50'],
            'position' => ['nullable', 'string', 'max:255'],

            'company_name' => ['nullable', 'string', 'max:255'],
            'company_id' => ['nullable', 'integer', 'exists:companies,id'],

            // stage can be set on create only; on update the dedicated actions handle it
            'pipeline_stage' => $lead
                ? ['prohibited']  // updates go through stage endpoint
                : ['required', Rule::in(LeadStage::activeValues())],
            'source' => ['required', Rule::in(LeadSource::values())],
            'estimated_value' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],

            'notes' => ['nullable', 'string'],

            'owner_id' => ['nullable', 'integer', 'exists:users,id'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'pipeline_stage.prohibited' => 'Stage changes go through the "Move stage" action.',
            'email.unique' => 'Another lead already uses this email address.',
        ];
    }
}