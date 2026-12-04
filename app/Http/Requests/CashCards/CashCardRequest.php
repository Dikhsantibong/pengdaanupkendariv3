<?php

namespace App\Http\Requests\CashCards;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * What the pengusul UL fills in on a cash card. The location is limited to
 * the UL of their Manager UL: Central or one of its plants.
 */
class CashCardRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();

        return [
            'title' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', Rule::in($user->cashCardGroup()?->locations() ?? [])],
            'value' => ['required', 'numeric', 'min:1', 'max:999999999999999'],
            'volume' => ['required', 'numeric', 'min:0.01', 'max:999999999999'],
            'unit_of_measure' => ['required', 'string', 'max:50'],
            'submit' => ['sometimes', 'boolean'],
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
            'title' => 'judul pekerjaan',
            'location' => 'unit / central',
            'value' => 'nilai',
            'volume' => 'volume',
            'unit_of_measure' => 'satuan',
        ];
    }

    /**
     * The card's fields, without the submit flag.
     *
     * @return array{title: string, location: string, value: numeric-string|int|float, volume: numeric-string|int|float, unit_of_measure: string}
     */
    public function cardData(): array
    {
        /** @var array{title: string, location: string, value: numeric-string|int|float, volume: numeric-string|int|float, unit_of_measure: string} */
        return $this->safe()->only(['title', 'location', 'value', 'volume', 'unit_of_measure']);
    }
}
