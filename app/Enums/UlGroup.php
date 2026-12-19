<?php

namespace App\Enums;

use App\Models\TargetUnit;

/**
 * The Unit Layanan (UL) of UP Kendari and the plants each one runs. A Manager
 * UL leads one of them; a cash card is raised for the UL itself (Central) or
 * for one of its plants.
 */
enum UlGroup: string
{
    case WuaWua = 'ulpltd_wua_wua';
    case Poasia = 'ulpltd_poasia';
    case Kolaka = 'ulpltd_kolaka';
    case BauBau = 'ulpltd_bau_bau';

    /**
     * The location of a cash card raised for the UL as a whole.
     */
    public const CENTRAL = 'Central';

    /**
     * The name of the UL.
     */
    public function label(): string
    {
        return match ($this) {
            self::WuaWua => 'ULPLTD Wua Wua',
            self::Poasia => 'ULPLTD Poasia',
            self::Kolaka => 'ULPLTD Kolaka',
            self::BauBau => 'ULPLTD Bau Bau',
        };
    }

    /**
     * The plants the UL runs.
     *
     * @return list<string>
     */
    public function units(): array
    {
        return match ($this) {
            self::WuaWua => ['PLTD Wua Wua', 'PLTD Langara'],
            self::Poasia => ['PLTD Poasia'],
            self::Kolaka => ['PLTD/G Kolaka', 'PLTD Lanipa Nipa', 'PLTM Mikuasi', 'PLTM Sabilambo'],
            self::BauBau => ['PLTD Bau Bau', 'PLTD Pasarwajo', 'PLTD Rongi', 'PLTM Winning', 'PLTD Ereke', 'PLTD Raha', 'PLTD Wangi Wangi'],
        };
    }

    /**
     * Normalized lowercase target unit name variants belonging to this UL.
     *
     * @return list<string>
     */
    public function targetUnitAliases(): array
    {
        return match ($this) {
            self::WuaWua => ['pltd wua wua', 'pltd langara'],
            self::Poasia => ['pltd poasia', 'pltd poasia containerized'],
            self::Kolaka => ['pltd/g kolaka', 'pltd kolaka', 'pltg kolaka', 'pltd lanipa', 'pltd lanipa nipa', 'pltd ladumpi', 'pltm sabilambo', 'pltm mikuasi'],
            self::BauBau => ['pltd bau bau', 'pltd pasar wajo', 'pltd pasarwajo', 'pltd rongi', 'pltm rongi', 'pltd winning', 'pltm winning', 'pltd ereke', 'pltd raha', 'pltd wangi wangi'],
        };
    }

    /**
     * IDs of TargetUnit records belonging to this UL (including soft-deleted rows).
     *
     * @return list<int>
     */
    public function targetUnitIds(): array
    {
        $aliases = $this->targetUnitAliases();

        return TargetUnit::withTrashed()
            ->get(['id', 'name'])
            ->filter(fn (TargetUnit $unit): bool => in_array(mb_strtolower(trim($unit->name)), $aliases, true))
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Where a cash card of the UL may be raised: the UL itself (Central),
     * then each of its plants.
     *
     * @return list<string>
     */
    public function locations(): array
    {
        return [self::CENTRAL, ...$this->units()];
    }

    /**
     * Every UL as a selectable option, with its plants.
     *
     * @return list<array{value: string, label: string, units: list<string>}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $group): array => ['value' => $group->value, 'label' => $group->label(), 'units' => $group->units()],
            self::cases(),
        );
    }
}
