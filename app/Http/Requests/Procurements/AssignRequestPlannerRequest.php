<?php

namespace App\Http\Requests\Procurements;

use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The PIC Perencana TL ICC appoints to write a request's Nota Dinas at
 * Rendan: one of the candidates offered for the job's PIC Perencana, or none.
 */
class AssignRequestPlannerRequest extends FormRequest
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
                        UserRole::PicPerencana->value,
                        UserRole::TeamLeaderIcc->value,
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
        return ['pic_id' => 'PIC perencana amandemen'];
    }
}
