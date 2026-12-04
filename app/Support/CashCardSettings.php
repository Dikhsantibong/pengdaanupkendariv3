<?php

namespace App\Support;

use App\Enums\CashCardState;
use App\Enums\UlGroup;
use App\Models\AppSetting;
use App\Models\CashCard;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Which staff member of Keuangan gives the cash cards of each UL their PRK
 * and COA, as the administrator set it.
 */
class CashCardSettings
{
    private const KEY = 'cash_card.finance_pics';

    /**
     * The PIC Keuangan of every UL, null where none is set.
     *
     * @return array<string, int|null>
     */
    public static function financePics(): array
    {
        /** @var array<string, mixed> $stored */
        $stored = AppSetting::query()->where('key', self::KEY)->value('value') ?? [];

        $pics = [];

        foreach (UlGroup::cases() as $group) {
            $id = $stored[$group->value] ?? null;
            $pics[$group->value] = is_numeric($id) ? (int) $id : null;
        }

        return $pics;
    }

    /**
     * The PIC Keuangan of one UL, if set and still active.
     */
    public static function financePicFor(UlGroup $group): ?User
    {
        $id = self::financePics()[$group->value];

        return $id === null ? null : User::query()->active()->find($id);
    }

    /**
     * Set the PIC Keuangan of every UL. The cards already waiting at
     * Keuangan follow their UL's new PIC.
     *
     * @param  array<string, int|null>  $pics
     */
    public static function update(array $pics, User $by): void
    {
        $value = [];

        foreach (UlGroup::cases() as $group) {
            $value[$group->value] = isset($pics[$group->value]) ? (int) $pics[$group->value] : null;
        }

        DB::transaction(function () use ($value, $by): void {
            AppSetting::query()->updateOrCreate(['key' => self::KEY], ['value' => $value, 'updated_by' => $by->id]);

            foreach ($value as $group => $picId) {
                if ($picId === null) {
                    continue;
                }

                CashCard::query()
                    ->where('ul_group', $group)
                    ->where('state', CashCardState::DiKeuangan->value)
                    ->update(['finance_pic_id' => $picId]);
            }
        });
    }
}
