<?php

namespace App\Enums;

/**
 * The papers of an amendment. The request files the Nota Dinas usulan, the
 * Notulen and the Lampiran Pendukung (required) and the partner's request
 * letter (optional); Rendan files its Nota Dinas; Laksdan files the signed
 * final document. The attendance list is no longer asked for; files already
 * filed stay.
 */
enum AmendmentFileKind: string
{
    case NotulenRapat = 'notulen_rapat';
    case DaftarHadir = 'daftar_hadir';
    case NotaDinas = 'nota_dinas';
    case SuratPermohonan = 'surat_permohonan';
    case DokumenTervalidasi = 'dokumen_tervalidasi';
    // The proposer's supporting attachment, asked for with the request.
    case LampiranPendukung = 'lampiran_pendukung';
    // Rendan's Nota Dinas, filed before handing it to Laksdan.
    case NotaDinasRendan = 'nota_dinas_rendan';

    /**
     * The name shown on the tab.
     */
    public function label(): string
    {
        return match ($this) {
            self::NotulenRapat => 'Notulen Rapat',
            self::DaftarHadir => 'Daftar Hadir',
            self::NotaDinas => 'Dokumen Nota Dinas Usulan',
            self::SuratPermohonan => 'Surat Permohonan Mitra (opsional)',
            self::DokumenTervalidasi => 'Dokumen Amandemen Final (TTD / Tervalidasi)',
            self::LampiranPendukung => 'Lampiran Pendukung',
            self::NotaDinasRendan => 'Dokumen Nota Dinas Amandemen (Rendan)',
        };
    }

    /**
     * Whether the request is held back until this paper is filed.
     */
    public function isRequired(): bool
    {
        return in_array($this, [self::NotulenRapat, self::NotaDinas, self::LampiranPendukung], true);
    }

    /**
     * Whether Laksdan files this paper, before issuing (not the proposer).
     */
    public function isIssuePaper(): bool
    {
        return $this === self::DokumenTervalidasi;
    }

    /**
     * Whether Rendan files this paper (not the proposer).
     */
    public function isRendanPaper(): bool
    {
        return $this === self::NotaDinasRendan;
    }

    /**
     * Whether the proposer files this paper with the request.
     */
    public function isRequestPaper(): bool
    {
        return ! $this->isIssuePaper() && ! $this->isRendanPaper();
    }

    /**
     * The papers the request asks for, in order.
     *
     * @return array<int, self>
     */
    public static function asked(): array
    {
        return [self::NotaDinas, self::NotulenRapat, self::LampiranPendukung, self::SuratPermohonan];
    }
}
