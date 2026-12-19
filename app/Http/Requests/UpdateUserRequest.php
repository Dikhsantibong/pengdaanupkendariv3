<?php

namespace App\Http\Requests;

use App\Enums\UlGroup;
use App\Enums\UserRole;
use App\Models\User;
use App\Support\UserNidCatalog;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    /**
     * Normalize the NID before validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('nid')) {
            $this->merge([
                'nid' => UserNidCatalog::normalizeNid((string) $this->input('nid')),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'nid' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('users', 'nid')->ignore($user->id)->whereNull('deleted_at'),
            ],
            'email' => [
                'nullable',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id)->whereNull('deleted_at'),
            ],
            'role' => ['required', Rule::enum(UserRole::class)],
            'position' => ['nullable', 'string', 'max:255'],
            'work_director_id' => [Rule::requiredIf(fn (): bool => in_array($this->input('role'), [UserRole::Pengusul->value, UserRole::DireksiPekerjaan->value], true)), 'nullable', 'integer', Rule::exists('work_directors', 'id')],
            // Nobody approves their own proposals as their own team leader.
            'team_leader_id' => [Rule::requiredIf(fn (): bool => $this->input('role') === UserRole::PengusulUl->value), Rule::when($this->input('role') === UserRole::PengusulUl->value, [Rule::exists('users', 'id')->where('role', UserRole::ManagerUl->value)->whereNull('deleted_at')]), 'nullable', 'integer', Rule::exists('users', 'id')->whereNull('deleted_at'), Rule::notIn([$user->id])],
            // A Manager UL leads one UL; a Pemantau UL watches one UL; a pengusul UL sits under a Manager UL.
            'ul_group' => [
                Rule::excludeIf(fn (): bool => ! in_array($this->input('role'), [UserRole::ManagerUl->value, UserRole::PemantauUl->value], true)),
                'required',
                Rule::enum(UlGroup::class),
            ],
            'target_unit_ids' => [
                Rule::excludeIf(fn (): bool => $this->input('role') !== UserRole::PemantauUl->value),
                'required',
                'array',
                'min:1',
            ],
            'target_unit_ids.*' => [
                Rule::excludeIf(fn (): bool => $this->input('role') !== UserRole::PemantauUl->value),
                'integer',
                Rule::exists('target_units', 'id')->whereNull('deleted_at'),
            ],
            'is_active' => ['required', 'boolean'],
            'password' => ['nullable', 'string', Password::default(), 'confirmed'],
        ];
    }

    /**
     * Get the human readable attribute names used in validation messages.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama',
            'nid' => 'NID',
            'email' => 'alamat email',
            'role' => 'peran',
            'position' => 'jabatan',
            'work_director_id' => 'bidang',
            'team_leader_id' => 'TL / atasan langsung',
            'ul_group' => 'UL',
            'target_unit_ids' => 'unit pembangkit yang dipantau',
            'target_unit_ids.*' => 'unit pembangkit yang dipantau',
            'is_active' => 'status aktif',
            'password' => 'kata sandi',
        ];
    }
}
