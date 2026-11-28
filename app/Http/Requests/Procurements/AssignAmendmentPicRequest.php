<?php

namespace App\Http\Requests\Procurements;

use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The PIC Pelaksana TL Pengadaan appoints to carry an amendment on: one of
 * the candidates offered for the job's PIC Pelaksana, or none.
 */
class AssignAmendmentPicRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'pic_id' => [
                'nullable',
                Rule::exists('users', 'id')
                    ->whereIn('role', [
                        UserRole::PicPelaksana->value,
                        UserRole::TeamLeaderPengadaan->value,
                    ])
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],
        ];
    }

    /**
     * Get the human readable attribute names used in validation messages.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['pic_id' => 'PIC pelaksana amandemen'];
    }
}
