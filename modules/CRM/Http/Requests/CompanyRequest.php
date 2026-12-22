<?php

namespace Modules\CRM\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\CRM\Models\Company;

class CompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $companyId = $this->route('company')?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'industry' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->hasDuplicateName()) {
                $existing = $this->existingCompany();

                $validator->errors()->add(
                    'name',
                    "A company named \"{$existing->name}\" already exists. "
                    . "If this is a different company, add something to distinguish the name "
                    . "(e.g. a city or branch)."
                );
            }
        });
    }

    private function hasDuplicateName(): bool
    {
        if ($this->boolean('allow_duplicate_name')) {
            return false;
        }

        $normalized = Company::normalizeName($this->input('name', ''));

        if ($normalized === '') {
            return false;
        }

        $query = Company::where('name_normalized', $normalized);

        $company = $this->route('company');
        if ($company) {
            $query->where('id', '!=', $company->id);
        }

        return $query->exists();
    }

    private function existingCompany(): Company
    {
        return Company::where(
            'name_normalized',
            Company::normalizeName($this->input('name', ''))
        )->firstOrFail();
    }
}