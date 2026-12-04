<?php

namespace App\Enums;

/**
 * Where a cash card stands: written by a pengusul UL, approved by their
 * Manager UL, completed with its PRK and COA by the PIC Keuangan of that UL,
 * then processed by TL Keuangan, which is the end of its road.
 */
enum CashCardState: string
{
    case Draft = 'draft';
    case MenungguManager = 'menunggu_manager';
    case Dikembalikan = 'dikembalikan';
    case DiKeuangan = 'di_keuangan';
    case MenungguTlKeuangan = 'menunggu_tl_keuangan';
    case Selesai = 'selesai';

    /**
     * The human readable label for the state.
     */
    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::MenungguManager => 'Menunggu Manager UL',
            self::Dikembalikan => 'Dikembalikan ke Pengusul',
            self::DiKeuangan => 'Di Staf Keuangan',
            self::MenungguTlKeuangan => 'Menunggu TL Keuangan',
            self::Selesai => 'Selesai Diproses',
        };
    }

    /**
     * The step a card was handed back from, as the pengusul reads it.
     */
    public function returnedFromLabel(): string
    {
        return match ($this) {
            self::MenungguManager => 'Manager UL',
            self::MenungguTlKeuangan => 'TL Keuangan',
            self::Selesai => 'TL Keuangan (setelah selesai diproses)',
            self::DiKeuangan => 'Staf Keuangan',
            self::Draft, self::Dikembalikan => 'Pengusul',
        };
    }

    /**
     * Whether the pengusul may still change it.
     */
    public function isEditable(): bool
    {
        return in_array($this, [self::Draft, self::Dikembalikan], true);
    }

    /**
     * Every state as a selectable option.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $state): array => ['value' => $state->value, 'label' => $state->label()], self::cases());
    }
}
