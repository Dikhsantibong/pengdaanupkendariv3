<?php

namespace App\Concerns;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

trait ProfileValidationRules
{
    /**
     * Get the validation rules used to validate user profiles.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function profileRules(?int $userId = null): array
    {
        return [
            'name' => $this->nameRules(),
            'nid' => $this->nidRules($userId),
            'email' => $this->emailRules($userId),
        ];
    }

    /**
     * Get the validation rules used to validate user names.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function nameRules(): array
    {
        return ['required', 'string', 'max:255'];
    }

    /**
     * Get the validation rules used to validate user NIDs.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function nidRules(?int $userId = null): array
    {
        $unique = Rule::unique(User::class, 'nid')->whereNull('deleted_at');

        if ($userId !== null) {
            $unique->ignore($userId);
        }

        return [
            'required',
            'string',
            'max:50',
            'regex:/^[A-Za-z0-9._-]+$/',
            $unique,
        ];
    }

    /**
     * Get the validation rules used to validate optional user emails.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function emailRules(?int $userId = null): array
    {
        $unique = Rule::unique(User::class)->whereNull('deleted_at');

        if ($userId !== null) {
            $unique->ignore($userId);
        }

        return [
            'nullable',
            'string',
            'email',
            'max:255',
            $unique,
        ];
    }
}
