<?php

namespace Modules\CRM\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $contact = $this->route('contact');
        $contactId = $contact?->id;

        return [
            'company_id' => ['nullable', 'integer', 'exists:companies,id'],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'email' => [
                'nullable',
                'email',
                'max:255',
                // Same email can repeat across companies, not within one
                Rule::unique('contacts', 'email')
                    ->ignore($contactId)
                    ->where(fn ($q) => $q->where('company_id', $this->input('company_id'))),
            ],
            'phone' => ['nullable', 'string', 'max:50'],
            'mobile' => ['nullable', 'string', 'max:50'],
            'position' => ['nullable', 'string', 'max:255'],
            'is_primary' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'This email is already used for another contact at the same company.',
        ];
    }
}