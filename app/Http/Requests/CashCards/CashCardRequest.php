<?php

namespace App\Http\Requests\CashCards;

use App\Models\CashCardItem;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            // The Rincian Pekerjaan: work items only (no group headings), each
            // with its own volume, unit and unit price. The card's value is
            // their total.
            'item_rows' => ['required', 'array', 'min:1', 'max:300'],
            'item_rows.*.kind' => ['required', Rule::in([CashCardItem::KIND_ITEM])],
            'item_rows.*.description' => ['required', 'string', 'max:2000'],
            'item_rows.*.volume' => ['exclude_unless:item_rows.*.kind,item', 'required', 'numeric', 'min:0.01', 'max:999999999999'],
            'item_rows.*.unit' => ['exclude_unless:item_rows.*.kind,item', 'required', 'string', 'max:50'],
            'item_rows.*.unit_price' => ['exclude_unless:item_rows.*.kind,item', 'required', 'numeric', 'min:0', 'max:999999999999999'],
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
            'item_rows' => 'rincian pekerjaan',
            'item_rows.*.description' => 'uraian pekerjaan',
            'item_rows.*.volume' => 'volume',
            'item_rows.*.unit' => 'satuan',
            'item_rows.*.unit_price' => 'harga satuan',
            'volume' => 'volume',
            'unit_of_measure' => 'satuan',
        ];
    }

    /**
     * Get the "after" validation callables for the request.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $items = array_filter($this->itemRows(), fn (array $row): bool => $row['kind'] === CashCardItem::KIND_ITEM);

                if ($items === []) {
                    $validator->errors()->add('item_rows', 'Rincian pekerjaan minimal berisi 1 item pekerjaan.');

                    return;
                }

                if ($this->total() < 1) {
                    $validator->errors()->add('item_rows', 'Total nilai rincian pekerjaan harus lebih dari 0.');
                }
            },
        ];
    }

    /**
     * The card's fields, without the submit flag. Its value is the total of
     * its Rincian Pekerjaan.
     *
     * @return array{title: string, location: string, value: float, volume: numeric-string|int|float, unit_of_measure: string}
     */
    public function cardData(): array
    {
        /** @var array{title: string, location: string, volume: numeric-string|int|float, unit_of_measure: string} $card */
        $card = $this->safe()->only(['title', 'location', 'volume', 'unit_of_measure']);

        return [...$card, 'value' => $this->total()];
    }

    /**
     * The Rincian Pekerjaan as typed, a heading without volume, unit or
     * price.
     *
     * @return list<array{kind: string, description: string, volume: float|null, unit: string|null, unit_price: float|null}>
     */
    public function itemRows(): array
    {
        /** @var array<int, array<string, mixed>> $rows */
        $rows = $this->validated('item_rows', []);

        return array_values(array_map(function (array $row): array {
            $isItem = $row['kind'] === CashCardItem::KIND_ITEM;

            return [
                'kind' => (string) $row['kind'],
                'description' => trim((string) $row['description']),
                'volume' => $isItem ? (float) $row['volume'] : null,
                'unit' => $isItem ? trim((string) $row['unit']) : null,
                'unit_price' => $isItem ? (float) $row['unit_price'] : null,
            ];
        }, $rows));
    }

    /**
     * The total of the work items: volume times unit price, summed.
     */
    public function total(): float
    {
        return round(array_sum(array_map(
            fn (array $row): float => ($row['volume'] ?? 0) * ($row['unit_price'] ?? 0),
            $this->itemRows(),
        )), 2);
    }
}
