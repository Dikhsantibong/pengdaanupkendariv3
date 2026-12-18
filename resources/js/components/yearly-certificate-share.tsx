import { Award, Check, Copy, MessageCircle } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

export type CertificateYear = {
    year: number;
    count: number;
    /** How many of them have every aspect scored. */
    complete_count: number;
    /** Signed link to every certificate of the year in one PDF. */
    url: string;
    /** Signed link to only the fully scored certificates. */
    complete_url: string;
};

/** Which certificates go into the shared PDF. */
export type CertificateScope = 'semua' | 'lengkap';

/** The chat message the yearly certificates are shared with. */
export function yearlyCertificateMessage(
    entry: CertificateYear,
    scope: CertificateScope,
): string {
    const completeOnly = scope === 'lengkap';

    return [
        'Yth Bapak/Ibu.',
        '',
        'Berikut Sertifikat Penilaian Kinerja Penyedia Barang dan Jasa:',
        `Tahun: ${entry.year}`,
        `Jumlah Sertifikat: ${completeOnly ? entry.complete_count : entry.count}`,
        `Isi: ${completeOnly ? 'Hanya penilaian yang sudah lengkap' : 'Semua penilaian (lengkap dan belum lengkap)'}`,
        'Lembar : Akumulasi (Laporan Kinerja Supplier)',
        '',
        'Silahkan buka tautan berikut untuk mendownload seluruh sertifikat penilaian :',
        completeOnly ? entry.complete_url : entry.url,
        '',
        'Terima kasih.',
        'Tim Pengadaan',
        'PT PLN Nusantara Power UP Kendari',
    ].join('\n');
}

/**
 * Share every certificate of a year at once: one signed PDF link sent in the
 * same WhatsApp message format the single certificate uses, with or without
 * the assessments not yet fully scored.
 */
export function YearlyCertificateShare({
    years,
    defaultYear,
}: {
    years: CertificateYear[];
    defaultYear: number | null;
}) {
    const [year, setYear] = useState<number | null>(
        years.find((entry) => entry.year === defaultYear)?.year ??
            years[0]?.year ??
            null,
    );
    const [scope, setScope] = useState<CertificateScope>('semua');
    const [copied, setCopied] = useState(false);

    if (years.length === 0) {
        return null;
    }

    const entry = years.find((row) => row.year === year) ?? years[0];
    const total = scope === 'lengkap' ? entry.complete_count : entry.count;
    const message = yearlyCertificateMessage(entry, scope);
    const whatsappUrl = `https://wa.me/?text=${encodeURIComponent(message)}`;

    const copy = () =>
        void navigator.clipboard.writeText(message).then(() => {
            setCopied(true);
            window.setTimeout(() => setCopied(false), 2000);
        });

    return (
        <section className="flex flex-col gap-3 rounded-md border border-border bg-card p-4 lg:flex-row lg:items-center lg:justify-between">
            <div className="flex items-start gap-3">
                <Award className="mt-0.5 size-5 shrink-0 text-amber-500" />
                <div className="space-y-0.5">
                    <p className="text-sm font-semibold">
                        Sertifikat Penilaian per Tahun
                    </p>
                    <p className="text-xs text-muted-foreground">
                        Sertifikat (akumulasi) tahun terpilih digabung dalam
                        satu PDF, pilih semua atau hanya yang sudah lengkap.
                        Bagikan lewat WhatsApp; penerima cukup membuka tautan
                        untuk mengunduh tanpa login.
                    </p>
                </div>
            </div>
            <div className="flex flex-wrap items-center gap-2">
                <Select
                    value={String(entry.year)}
                    onValueChange={(value) => setYear(Number(value))}
                >
                    <SelectTrigger
                        className="w-28"
                        aria-label="Tahun sertifikat"
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {years.map((row) => (
                            <SelectItem key={row.year} value={String(row.year)}>
                                {row.year}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                <Select
                    value={scope}
                    onValueChange={(value) =>
                        setScope(value as CertificateScope)
                    }
                >
                    <SelectTrigger
                        className="w-64"
                        aria-label="Sertifikat yang diunduh"
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="semua">
                            Semua penilaian ({entry.count})
                        </SelectItem>
                        <SelectItem value="lengkap">
                            Hanya yang lengkap ({entry.complete_count})
                        </SelectItem>
                    </SelectContent>
                </Select>
                {total === 0 ? (
                    <span className="text-xs text-amber-700 dark:text-amber-400">
                        Belum ada penilaian lengkap di tahun ini.
                    </span>
                ) : (
                    <>
                        <Button variant="outline" onClick={copy}>
                            {copied ? (
                                <Check className="size-4" />
                            ) : (
                                <Copy className="size-4" />
                            )}
                            {copied ? 'Tersalin' : 'Salin Pesan'}
                        </Button>
                        <Button
                            asChild
                            className="bg-green-600 text-white hover:bg-green-700"
                        >
                            <a
                                href={whatsappUrl}
                                target="_blank"
                                rel="noopener"
                            >
                                <MessageCircle className="size-4" />
                                Bagikan via WhatsApp
                            </a>
                        </Button>
                    </>
                )}
            </div>
        </section>
    );
}
