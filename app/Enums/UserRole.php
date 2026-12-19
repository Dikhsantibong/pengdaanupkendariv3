<?php

namespace App\Enums;

enum UserRole: string
{
    case Administrator = 'administrator';
    case TeamLeaderPengadaan = 'team_leader_pengadaan';
    case TeamLeaderIcc = 'team_leader_icc';
    case PicPerencana = 'pic_perencana';
    case PicPelaksana = 'pic_pelaksana';
    case DireksiPekerjaan = 'direksi_pekerjaan';
    case Pengusul = 'pengusul';
    case Keuangan = 'keuangan';
    case Anggaran = 'anggaran';
    /** Manager UP: follows every job, its budget and its payments, read-only. */
    case Manager = 'manager';
    /** Manager UL: approves the cash cards of its UL, and nothing else. */
    case ManagerUl = 'manager_ul';
    /** Pengusul UL: raises cash cards for its UL, and nothing else. */
    case PengusulUl = 'pengusul_ul';
    /** Pemantau UL: watches procurement stage and checklist progress for its UL only, without file access. */
    case PemantauUl = 'pemantau_ul';

    /**
     * Get the human readable label for the role.
     */
    public function label(): string
    {
        return match ($this) {
            self::Administrator => 'Administrator',
            self::TeamLeaderPengadaan => 'Team Leader Pengadaan',
            self::TeamLeaderIcc => 'Team Leader ICC',
            self::PicPerencana => 'PIC Perencana',
            self::PicPelaksana => 'PIC Pelaksana',
            self::DireksiPekerjaan => 'Direksi Pekerjaan (Asman/TL)',
            self::Pengusul => 'Pengusul (Staf/TL Bidang)',
            self::Keuangan => 'Keuangan',
            self::Anggaran => 'Anggaran',
            self::Manager => 'Manager UP',
            self::ManagerUl => 'Manager UL',
            self::PengusulUl => 'Pengusul Cash Card (UL)',
            self::PemantauUl => 'Pemantau Pengadaan UL',
        };
    }

    /**
     * Determine whether the role may oversee every procurement in the system.
     */
    public function isSupervisor(): bool
    {
        return in_array($this, [self::Administrator, self::TeamLeaderPengadaan, self::TeamLeaderIcc], true);
    }

    /**
     * Whether the role only watches: it sees every job and acts on none.
     */
    public function isMonitorOnly(): bool
    {
        return $this === self::Manager;
    }

    /**
     * Whether the role works on cash cards only: every other menu and page
     * stays closed to it.
     */
    public function isCashCardOnly(): bool
    {
        return in_array($this, [self::ManagerUl, self::PengusulUl], true);
    }

    /**
     * Whether the role only monitors procurement stage and checklist progress
     * for its own UL without access to files or any other module.
     */
    public function isUlMonitorOnly(): bool
    {
        return $this === self::PemantauUl;
    }

    /**
     * Get every role as a selectable option.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $role): array => ['value' => $role->value, 'label' => $role->label()],
            self::cases(),
        );
    }
}
