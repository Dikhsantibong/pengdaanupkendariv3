<?php

namespace App\Enums;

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
