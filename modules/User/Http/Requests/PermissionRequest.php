<?php

namespace Modules\User\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PermissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $permission = $this->route('permission');

        return [
            'name' => [
                'required', 'string', 'max:125',
                'regex:/^[a-z][a-z0-9_]*\.[a-z][a-z0-9_]*$/',
                // Permission names are unique per guard
                Rule::unique('permissions', 'name')
                    ->where('guard_name', 'web')
                    ->ignore($permission?->uuid, 'uuid'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'A permission with this name already exists.',
        ];
    }
}