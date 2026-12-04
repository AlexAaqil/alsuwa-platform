<?php

namespace App\Concerns;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

trait ProfileValidationRules
{
    /**
     * Get the validation rules used to validate user profiles.
     *
     * @return array<string, array<int, Unique|ValidationRule|array<mixed>|string>>
     */
    protected function profileRules(?int $userId = null): array
    {
        return [
            'name' => $this->nameRules(),
            'email' => $this->emailRules($userId),
            'phone' => $this->phoneRules(),
        ];
    }

    /**
     * Get the validation rules used to validate user names.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function nameRules(): array
    {
        return ['required', 'string', 'max:255'];
    }

    /**
     * Get the validation rules used to validate user emails.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function emailRules(?int $userId = null): array
    {
        return [
            'required',
            'string',
            'email',
            'max:255',
            $userId === null
                ? Rule::unique(User::class)
                : Rule::unique(User::class)->ignore($userId),
        ];
    }

    protected function phoneRules(): array
    {
        return ['nullable', 'string', 'phone:INTERNATIONAL'];
    }

    /**
     * Messages for the profile validation rules.
     *
     * @return array<string, string>
     */
    protected function profileMessages(): array
    {
        return [
            'phone.phone' => 'The :attribute must be a valid international phone number, including the country code (e.g. +254 746 055 487).',
        ];
    }

    /**
     * Attribute labels for the profile validation rules.
     *
     * @return array<string, string>
     */
    protected function profileAttributes(): array
    {
        return [
            'phone' => 'phone number',
        ];
    }
}
