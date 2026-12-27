<?php

namespace Modules\Project\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Project\Enums\DeliveryStatus;
use Modules\Project\Enums\ProjectStatus;
use Modules\Project\Enums\ProjectType;

class ProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],

            'project_type' => ['required', Rule::in(ProjectType::values())],
            'status' => ['required', Rule::in(ProjectStatus::values())],
            'delivery_status' => ['nullable', Rule::in(DeliveryStatus::values())],

            'company_id' => ['nullable', 'integer', 'exists:companies,id'],
            'lead_id' => ['nullable', 'integer', 'exists:users,id'],

            'start_date' => ['nullable', 'date'],
            'deadline' => ['nullable', 'date', 'after_or_equal:start_date'],
            'project_value' => ['nullable', 'numeric', 'min:0'],
            'project_cost' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'billable' => ['boolean'],

            'notes' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'deadline.after_or_equal' => 'Deadline must be on or after the start date.',
        ];
    }
}