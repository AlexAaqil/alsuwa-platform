<?php

namespace Modules\Project\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TimeLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $project = $this->route('project');

        return [
            'task_id' => [
                'nullable',
                'integer',
                Rule::exists('project_tasks', 'id')
                    ->where('project_id', $project?->id),
            ],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'log_date' => ['required', 'date', 'before_or_equal:today'],
            'minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'notes' => ['nullable', 'string'],
            'is_billable' => ['boolean'],
        ];
    }
}