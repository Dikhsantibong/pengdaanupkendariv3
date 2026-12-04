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
        // Without a Rincian Pekerjaan, the card's own value, volume and unit
        // are typed; with one, the value is its total and they are not asked.
        $withoutItems = fn (): bool => ! $this->hasItems();

        return [
            'title' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', Rule::in($user->cashCardGroup()?->locations() ?? [])],
            // The period the card is for: a year and a month.
            'period_year' => ['required', 'integer', 'between:2000,2100'],
            'period_month' => ['required', 'integer', 'between:1,12'],
            'value' => [Rule::excludeIf(fn (): bool => $this->hasItems()), 'required', 'numeric', 'min:1', 'max:999999999999999'],
            'volume' => [Rule::excludeIf(fn (): bool => $this->hasItems()), Rule::requiredIf($withoutItems), 'numeric', 'min:0.01', 'max:999999999999'],
            'unit_of_measure' => [Rule::excludeIf(fn (): bool => $this->hasItems()), Rule::requiredIf($withoutItems), 'string', 'max:50'],
            // The Rincian Pekerjaan, optional: work items only (no group
            // headings), each with its own volume, unit and unit price.
            'item_rows' => ['nullable', 'array', 'max:300'],
            'item_rows.*.kind' => ['required', Rule::in([CashCardItem::KIND_ITEM])],
            'item_rows.*.description' => ['required', 'string', 'max:2000'],
            'item_rows.*.volume' => ['exclude_unless:item_rows.*.kind,item', 'required', 'numeric', 'min:0.01', 'max:999999999999'],
            'item_rows.*.unit' => ['exclude_unless:item_rows.*.kind,item', 'required', 'string', 'max:50'],
            'item_rows.*.unit_price' => ['exclude_unless:item_rows.*.kind,item', 'required', 'numeric', 'min:0', 'max:999999999999999'],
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
            'period_year' => 'tahun periode',
            'period_month' => 'bulan periode',
            'value' => 'nilai',
            'volume' => 'volume',
            'unit_of_measure' => 'satuan',
            'item_rows' => 'rincian pekerjaan',
            'item_rows.*.description' => 'uraian pekerjaan',
            'item_rows.*.volume' => 'volume',
            'item_rows.*.unit' => 'satuan',
            'item_rows.*.unit_price' => 'harga satuan',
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

                if ($this->hasItems() && $this->total() < 1) {
                    $validator->errors()->add('item_rows', 'Total nilai rincian pekerjaan harus lebih dari 0.');
                }
            },
        ];
    }

    /**
     * Whether the card comes with a Rincian Pekerjaan.
     */
    public function hasItems(): bool
    {
        $rows = $this->input('item_rows');

        return is_array($rows) && $rows !== [];
    }

    /**
     * The card's fields, without the submit flag. With a Rincian Pekerjaan,
     * its value is their total and it has no volume or unit of its own.
     *
     * @return array{title: string, location: string, period_year: int, period_month: int, value: float, volume: float|null, unit_of_measure: string|null}
     */
    public function cardData(): array
    {
        $title = (string) $this->validated('title');
        $location = (string) $this->validated('location');
        $period = [
            'period_year' => (int) $this->validated('period_year'),
            'period_month' => (int) $this->validated('period_month'),
        ];

        if ($this->hasItems()) {
            return ['title' => $title, 'location' => $location, ...$period, 'value' => $this->total(), 'volume' => null, 'unit_of_measure' => null];
        }

        return [
            'title' => $title,
            'location' => $location,
            ...$period,
            'value' => (float) $this->validated('value'),
            'volume' => (float) $this->validated('volume'),
            'unit_of_measure' => trim((string) $this->validated('unit_of_measure')),
        ];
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
