import { Head, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    Ban,
    Check,
    Copy,
    Download,
    Edit,
    Link2,
    MessageCircle,
    Printer,
    Save,
    Trash2,
} from 'lucide-react';
import { useState, useRef, useEffect } from 'react';
import { AssessmentSendPanel } from '@/components/assessment-send-panel';
import { confirmAction } from '@/components/confirm-dialog';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { formatDate, formatDateTime } from '@/lib/format';
import { dashboard } from '@/routes';
import vendorAssessments from '@/routes/vendor-assessments';

/** The scale printed on the official form. */
const LEVELS = [1, 2, 3, 4, 5];
const UNSCORED = 'none';

type AspectRow = {
    aspect_id: number;
    name: string;
    preamble: string | null;
    indicators: string[];
    sort_order: number;
    level: number | null;
    note: string | null;
    scored_by: string | null;
    scored_at: string | null;
};

type Invitation = {
    url: string;
    whatsapp_url: string | null;
    recipient_name: string | null;
    recipient_phone: string | null;
    expires_at: string | null;
    opened_at: string | null;
    submitted_at: string | null;
    revoked_at: string | null;
    is_open: boolean;
    has_signature: boolean;
};

type FormSheet = {
    id: number;
    code: string;
    name: string;
    assessor_title: string;
    assessor_name: string | null;
    assessor_options: string[];
    description: string | null;
    aspects: AspectRow[];
    invitation: Invitation | null;
};

type RecapAspect = {
    aspect_id: number;
    name: string;
    preamble: string | null;
    indicators: string[];
    average: number | null;
    contributors: Array<{ form: string; level: number }>;
    pending: number;
};

type Assessment = {
    id: number;
    procurement_id: number | null;
    procurement_number: string | null;
    project: string;
    po_number: string | null;
    po_date: string | null;
    amendment_number: string | null;
    bastp_date: string | null;
    vendor_name: string;
    has_penalty: boolean;
    form_number: string;
    revision_number: string;
    form_date: string | null;
    place: string;
    notes: string | null;
    created_by: string | null;
};

/** Render a level the way the form does, with a comma decimal mark. */
function level(value: number | null): string {
    if (value === null) {
        return '—';
    }

    return value
        .toFixed(2)
        .replace(/\.?0+$/, '')
        .replace('.', ',');
}

export default function ShowVendorAssessment({
    assessment,
    forms,
    recap,
    panitiaUrl,
    akumulasiUrl,
    printAllUrl,
}: {
    assessment: Assessment;
    forms: FormSheet[];
    recap: {
        aspects: RecapAspect[];
        overall_average: number | null;
        scored: number;
        total: number;
    };
    panitiaUrl: string;
    akumulasiUrl: string;
    printAllUrl: string;
}) {
    const [tab, setTab] = useState('rekap');
    const tabsRef = useRef<HTMLDivElement>(null);
    const openSheet = (code: string) => {
        setTab(code);
        tabsRef.current?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };

    const printUrl = (formId?: number) =>
        vendorAssessments.print(
            formId === undefined
                ? { assessment: assessment.id }
                : { assessment: assessment.id, form: formId },
        ).url;

    const bastpFormatted = assessment.bastp_date
        ? formatDate(assessment.bastp_date)
        : '-';

    const panitiaMessage = [
        'Yth Bapak/Ibu.',
        'PANITIA PENERIMA',
        '',
        'Berikut Formulir Penilaian Kinerja Penyedia Barang dan Jasa:',
        `Pekerjaan: ${assessment.project}`,
        `Penyedia: ${assessment.vendor_name}`,
        `Tanggal Kontrak: ${assessment.po_date ? formatDate(assessment.po_date) : '-'}`,
        assessment.amendment_number
            ? `Amandemen: ${assessment.amendment_number}`
            : null,
        `Tanggal BASTP: ${bastpFormatted}`,
        `Denda: ${assessment.has_penalty ? 'Ada' : 'Tidak Ada'}`,
        'Lembar: Rekapitulasi',
        '',
        'Silahkan buka tautan berikut untuk mendownload hasil penilaian :',
        panitiaUrl,
        '',
        'Terima kasih.',
        'Tim Pengadaan',
        'PT PLN Nusantara Power UP Kendari',
    ]
        .filter(Boolean)
        .join('\n');

    const panitiaWhatsappUrl = `https://wa.me/6285242687765?text=${encodeURIComponent(panitiaMessage)}`;

    return (
        <>
            <Head title={`Penilaian ${assessment.vendor_name}`} />

            <div className="flex flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    eyebrow={`${assessment.form_number} · Rev ${assessment.revision_number}`}
                    title="Penilaian Kinerja Penyedia Barang dan Jasa"
                    description={`${assessment.vendor_name} · ${assessment.project}`}
                    actions={
                        <div className="flex flex-wrap items-center gap-2">
                            <Button
                                variant="ghost"
                                // Back to the partner's page listing its
                                // assessments, where this one was opened.
                                onClick={() =>
                                    router.visit(
                                        vendorAssessments.vendor({
                                            query: {
                                                nama: assessment.vendor_name,
                                            },
                                        }).url,
                                    )
                                }
                            >
                                <ArrowLeft className="size-4" />
                                Kembali
                            </Button>
                            <EditHeaderDialog assessment={assessment} />
                            <Button
                                asChild
                                className="bg-green-600 text-white hover:bg-green-700"
                            >
                                <a href={printAllUrl} target="_blank">
                                    <Printer className="size-4" />
                                    Cetak Semua
                                </a>
                            </Button>
                            <Button asChild>
                                <a
                                    href={
                                        vendorAssessments.downloadAll(
                                            assessment.id,
                                        ).url
                                    }
                                >
                                    <Download className="size-4" />
                                    Unduh Semua Dokumen
                                </a>
                            </Button>
                            {forms.every((sheet) =>
                                sheet.aspects.every((a) => a.level !== null),
                            ) ? (
                                <Button
                                    asChild
                                    className="bg-green-600 text-white hover:bg-green-700"
                                >
                                    <a
                                        href={panitiaWhatsappUrl}
                                        target="_blank"
                                    >
                                        <MessageCircle className="size-4" />
                                        Kirim ke Panitia
                                    </a>
                                </Button>
                            ) : (
                                <Button
                                    disabled
                                    className="cursor-not-allowed bg-green-600/50 text-white"
                                    title="Semua lembar penilaian harus terisi sebelum mengirim ke panitia"
                                >
                                    <MessageCircle className="size-4" />
                                    Kirim ke Panitia
                                </Button>
                            )}
                            <Button
                                variant="destructive"
                                onClick={() => {
                                    void (async () => {
                                        const confirmed = await confirmAction({
                                            title: 'Arsipkan Formulir Penilaian',
                                            description:
                                                'Formulir penilaian mitra ini akan diarsipkan.',
                                            confirmLabel: 'Arsipkan',
                                            variant: 'destructive',
                                        });

                                        if (!confirmed) {
                                            return;
                                        }

                                        router.delete(
                                            vendorAssessments.destroy(
                                                assessment.id,
                                            ).url,
                                        );
                                    })();
                                }}
                            >
                                <Trash2 className="size-4" />
                                Arsipkan
                            </Button>
                        </div>
                    }
                />

                <dl className="grid gap-3 rounded-md border border-border bg-card p-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                    <Field label="Pekerjaan" value={assessment.project} />
                    <Field label="Penyedia" value={assessment.vendor_name} />
                    <Field
                        label="No Kontrak"
                        value={
                            assessment.po_number === null
                                ? '—'
                                : `${assessment.po_number}${
                                      assessment.po_date
                                          ? ` · ${formatDate(assessment.po_date)}`
                                          : ''
                                  }`
                        }
                    />
                    {assessment.amendment_number && (
                        <Field
                            label="Amandemen"
                            value={assessment.amendment_number}
                        />
                    )}

                    <Field
                        label="Nilai Akhir"
                        value={`${level(recap.overall_average)} (${recap.scored}/${recap.total} aspek dinilai)`}
                    />
                    <Field
                        label="Tgl BASTP"
                        value={
                            assessment.bastp_date
                                ? formatDate(assessment.bastp_date)
                                : '—'
                        }
                    />
                    <Field label="No Formulir" value={assessment.form_number} />
                    <Field
                        label="No Revisi"
                        value={assessment.revision_number}
                    />
                    <Field
                        label="Tgl Formulir"
                        value={
                            assessment.form_date
                                ? formatDate(assessment.form_date)
                                : '—'
                        }
                    />
                    <Field label="Tempat" value={assessment.place} />
                    <Field label="Catatan" value={assessment.notes || '—'} />
                </dl>

                <AssessmentSendPanel
                    assessmentId={assessment.id}
                    sheets={forms}
                    onEdit={openSheet}
                />

                <Tabs
                    ref={tabsRef}
                    defaultValue="rekap"
                    value={tab}
                    onValueChange={setTab}
                    className="scroll-mt-4"
                >
                    <TabsList className="h-auto flex-wrap">
                        <TabsTrigger value="rekap">Akumulasi</TabsTrigger>
                        {forms.map((sheet) => (
                            <TabsTrigger key={sheet.id} value={sheet.code}>
                                {sheet.name}
                            </TabsTrigger>
                        ))}
                    </TabsList>

                    <TabsContent value="rekap" className="mt-4">
                        <RecapPanel
                            assessment={assessment}
                            recap={recap}
                            printUrl={printUrl()}
                            akumulasiUrl={akumulasiUrl}
                        />
                    </TabsContent>

                    {forms.map((sheet) => (
                        <TabsContent
                            key={sheet.id}
                            value={sheet.code}
                            className="mt-4"
                        >
                            <SheetPanel
                                assessment={assessment}
                                sheet={sheet}
                                printUrl={printUrl(sheet.id)}
                            />
                        </TabsContent>
                    ))}
                </Tabs>
            </div>
        </>
    );
}

function Field({ label, value }: { label: string; value: string }) {
    return (
        <div>
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className="font-medium">{value}</dd>
        </div>
    );
}

/**
 * The WhatsApp handoff for one sheet.
 *
 * Nothing is sent from the server. Issuing mints the link, and the button opens
 * WhatsApp with the message already written so the administrator presses send
 * from their own account.
 */
function SigningLinkPanel({
    assessment,
    sheet,
    selectedAssessorName,
}: {
    assessment: Assessment;
    sheet: FormSheet;
    selectedAssessorName?: string;
}) {
    const invitation = sheet.invitation;

    // Parse assessor_options from format "NAME (PHONE)" into { name, phone }
    const defaultPresets = (sheet.assessor_options ?? []).map((option) => {
        const match = option.match(/^(.+?)\s*\(([^)]+)\)$/);
        if (match) {
            return { name: match[1].trim(), phone: match[2].trim() };
        }
        return { name: option, phone: '' };
    });
    const defaultPreset = defaultPresets[0];

    const [name, setName] = useState(
        invitation?.recipient_name ?? defaultPreset?.name ?? '',
    );
    const [phone, setPhone] = useState(
        invitation?.recipient_phone ?? defaultPreset?.phone ?? '',
    );
    const [copied, setCopied] = useState(false);

    const isFirstRender = useRef(true);
    useEffect(() => {
        if (isFirstRender.current) {
            isFirstRender.current = false;
            return;
        }
        if (selectedAssessorName && selectedAssessorName !== '___unscored___') {
            // Try to parse the selected value directly (it may be "NAME (PHONE)" format)
            const selectedMatch = selectedAssessorName.match(
                /^(.+?)\s*\(([^)]+)\)$/,
            );
            if (selectedMatch) {
                setName(selectedMatch[1].trim());
                setPhone(selectedMatch[2].trim());
            } else {
                // Fallback: try matching against parsed presets by name
                const preset = defaultPresets.find(
                    (p) =>
                        p.name.toLowerCase() ===
                        selectedAssessorName.toLowerCase(),
                );
                if (preset) {
                    setName(preset.name);
                    setPhone(preset.phone);
                } else {
                    setName(selectedAssessorName);
                }
            }
        }
    }, [selectedAssessorName]);

    const issue = () =>
        router.post(
            vendorAssessments.links.store({
                assessment: assessment.id,
                form: sheet.id,
            }).url,
            { recipient_name: name || null, recipient_phone: phone || null },
            { preserveScroll: true },
        );

    const revoke = () =>
        router.delete(
            vendorAssessments.links.destroy({
                assessment: assessment.id,
                form: sheet.id,
            }).url,
            { preserveScroll: true },
        );

    const copy = () => {
        if (invitation === null) {
            return;
        }

        void navigator.clipboard.writeText(invitation.url).then(() => {
            setCopied(true);
            window.setTimeout(() => setCopied(false), 2000);
        });
    };

    const status = (() => {
        if (invitation === null) {
            return null;
        }

        if (invitation.submitted_at !== null) {
            return `Sudah ditandatangani ${formatDateTime(invitation.submitted_at)}`;
        }

        if (invitation.revoked_at !== null) {
            return 'Tautan dibatalkan';
        }

        if (!invitation.is_open) {
            return 'Tautan kedaluwarsa';
        }

        if (invitation.opened_at !== null) {
            return `Dibuka ${formatDateTime(invitation.opened_at)}, belum dikirim`;
        }

        return `Terkirim, belum dibuka · berlaku sampai ${formatDateTime(invitation.expires_at)}`;
    })();

    const normalizePhone = (p: string) => {
        if (!p) return '';
        const digits = p.replace(/\D+/g, '');
        if (digits.startsWith('0')) return '62' + digits.slice(1);
        if (!digits.startsWith('62')) return '62' + digits;
        return digits;
    };

    const isDirty =
        invitation !== null &&
        (name.trim() !== (invitation.recipient_name ?? '') ||
            normalizePhone(phone) !== (invitation.recipient_phone ?? ''));

    // The message is written by the server, the same for every sheet.
    const whatsappUrl = invitation?.whatsapp_url ?? null;

    return (
        <div className="border-b border-border bg-muted/30 p-4">
            <div className="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-end">
                <div className="grid w-full gap-1.5 sm:w-auto">
                    <Label
                        htmlFor={`recipient-name-${sheet.id}`}
                        className="text-xs"
                    >
                        Nama Penerima
                    </Label>
                    <Input
                        id={`recipient-name-${sheet.id}`}
                        value={name}
                        onChange={(event) => setName(event.target.value)}
                        placeholder="Nama penandatangan"
                        className="h-9 w-full sm:w-56"
                        autoComplete="off"
                    />
                </div>
                <div className="grid w-full gap-1.5 sm:w-auto">
                    <Label
                        htmlFor={`recipient-phone-${sheet.id}`}
                        className="text-xs"
                    >
                        Nomor WhatsApp
                    </Label>
                    <Input
                        id={`recipient-phone-${sheet.id}`}
                        value={phone}
                        onChange={(event) => setPhone(event.target.value)}
                        placeholder="08xxxxxxxxxx"
                        className="h-9 w-full sm:w-44"
                        inputMode="tel"
                        autoComplete="off"
                    />
                </div>

                <Button
                    variant={isDirty ? 'default' : 'outline'}
                    onClick={issue}
                >
                    <Link2 className="size-4" />
                    {invitation === null ? 'Buat Tautan' : 'Buat Tautan Baru'}
                </Button>

                {invitation !== null && (
                    <>
                        <Button variant="outline" onClick={copy}>
                            {copied ? (
                                <Check className="size-4" />
                            ) : (
                                <Copy className="size-4" />
                            )}
                            {copied ? 'Tersalin' : 'Salin Tautan'}
                        </Button>

                        {whatsappUrl !== null && (
                            <>
                                {isDirty ? (
                                    <span className="ml-2 text-xs font-medium text-amber-600">
                                        Data penerima berubah, silakan klik Buat
                                        Tautan Baru
                                    </span>
                                ) : (
                                    <Button asChild>
                                        <a
                                            href={whatsappUrl}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            <MessageCircle className="size-4" />
                                            Kirim via WhatsApp
                                        </a>
                                    </Button>
                                )}
                            </>
                        )}

                        {invitation.is_open && (
                            <Button variant="ghost" onClick={revoke}>
                                <Ban className="size-4" />
                                Batalkan
                            </Button>
                        )}
                    </>
                )}
            </div>

            {status !== null && (
                <p className="mt-2 text-xs text-muted-foreground">
                    {status}
                    {invitation?.has_signature
                        ? ' · tanda tangan tersimpan'
                        : ''}
                </p>
            )}

            {invitation === null && (
                <p className="mt-2 text-xs text-muted-foreground">
                    Buat tautan untuk mengirim lembar ini ke penilai. Penilai
                    cukup membuka tautan, memberi nilai, dan tanda tangan tanpa
                    perlu akun.
                </p>
            )}
        </div>
    );
}

/**
 * One assessor sheet: the aspects it scores, and the level given to each.
 */
function SheetPanel({
    assessment,
    sheet,
    printUrl,
}: {
    assessment: Assessment;
    sheet: FormSheet;
    printUrl: string;
}) {
    const [assessorName, setAssessorName] = useState(
        sheet.assessor_name ??
            (sheet.assessor_options.length === 1
                ? sheet.assessor_options[0]
                : ''),
    );
    const [levels, setLevels] = useState<Record<number, number | null>>(
        Object.fromEntries(
            sheet.aspects.map((aspect) => [aspect.aspect_id, aspect.level]),
        ),
    );

    const form = useForm({});

    const submit = () => {
        router.put(
            vendorAssessments.scores.update({
                assessment: assessment.id,
                form: sheet.id,
            }).url,
            {
                assessor_name: assessorName || null,
                scores: sheet.aspects.map((aspect) => ({
                    aspect_id: aspect.aspect_id,
                    level: levels[aspect.aspect_id] ?? null,
                    note: aspect.note,
                })),
            },
            { preserveScroll: true },
        );
    };

    return (
        <section className="rounded-md border border-border bg-card">
            <header className="flex flex-col gap-3 border-b border-border p-4 lg:flex-row lg:items-end lg:justify-between">
                <div className="space-y-1">
                    <h2 className="text-sm font-semibold">
                        Lembar Penilaian — {sheet.name}
                    </h2>
                    <p className="text-xs text-muted-foreground">
                        Penilai: {sheet.assessor_title}
                        {sheet.description ? ` · ${sheet.description}` : ''}
                    </p>
                </div>

                <div className="flex flex-wrap items-end gap-2">
                    <div className="grid gap-1.5">
                        <Label
                            htmlFor={`assessor-${sheet.id}`}
                            className="text-xs"
                        >
                            Nama Penilai
                        </Label>
                        {sheet.assessor_options.length > 1 ? (
                            <Select
                                value={
                                    assessorName === ''
                                        ? UNSCORED
                                        : assessorName
                                }
                                onValueChange={(value) =>
                                    setAssessorName(
                                        value === UNSCORED ? '' : value,
                                    )
                                }
                            >
                                <SelectTrigger
                                    id={`assessor-${sheet.id}`}
                                    className="h-9 w-56"
                                >
                                    <SelectValue placeholder="Pilih penilai" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value={UNSCORED}>
                                        Belum dipilih
                                    </SelectItem>
                                    {sheet.assessor_options.map((name) => (
                                        <SelectItem key={name} value={name}>
                                            {name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        ) : sheet.assessor_options.length === 1 ? (
                            <div className="flex h-9 w-56 items-center overflow-hidden rounded-md border border-input bg-muted px-3 text-sm text-ellipsis whitespace-nowrap text-muted-foreground">
                                {assessorName}
                            </div>
                        ) : (
                            <Input
                                id={`assessor-${sheet.id}`}
                                value={assessorName}
                                onChange={(event) =>
                                    setAssessorName(event.target.value)
                                }
                                placeholder="Nama yang menandatangani"
                                className="h-9 w-56"
                                autoComplete="off"
                            />
                        )}
                    </div>
                    <Button asChild variant="outline">
                        <a href={printUrl} target="_blank">
                            <Printer className="size-4" />
                            Cetak Lembar
                        </a>
                    </Button>
                    <Button onClick={submit} disabled={form.processing}>
                        <Save className="size-4" />
                        Simpan Penilaian
                    </Button>
                </div>
            </header>

            <SigningLinkPanel
                assessment={assessment}
                sheet={sheet}
                selectedAssessorName={assessorName}
            />

            <Table>
                <TableHeader className="bg-muted/60">
                    <TableRow className="hover:bg-transparent">
                        <TableHead className="w-14 text-center">No.</TableHead>
                        <TableHead>Indikator Penilaian</TableHead>
                        <TableHead className="w-44 text-center">
                            Level (Nilai 1-5)
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {sheet.aspects.map((aspect) => (
                        <TableRow key={aspect.aspect_id}>
                            <TableCell className="tabular text-center align-top font-semibold">
                                {aspect.sort_order}
                            </TableCell>
                            <TableCell className="align-top">
                                <p className="text-sm font-semibold italic">
                                    {aspect.name} :
                                </p>
                                {aspect.preamble && (
                                    <p className="mt-0.5 text-xs text-muted-foreground">
                                        {aspect.preamble}
                                    </p>
                                )}
                                <ol className="mt-1 ml-4 list-[lower-alpha] space-y-0.5 text-xs text-muted-foreground">
                                    {aspect.indicators.map((indicator) => (
                                        <li key={indicator}>{indicator}</li>
                                    ))}
                                </ol>
                                {aspect.scored_by && (
                                    <p className="mt-1 text-[11px] text-muted-foreground">
                                        Dinilai oleh {aspect.scored_by}
                                    </p>
                                )}
                            </TableCell>
                            <TableCell className="align-top">
                                <Select
                                    value={
                                        levels[aspect.aspect_id] == null
                                            ? UNSCORED
                                            : String(levels[aspect.aspect_id])
                                    }
                                    onValueChange={(value) =>
                                        setLevels((current) => ({
                                            ...current,
                                            [aspect.aspect_id]:
                                                value === UNSCORED
                                                    ? null
                                                    : Number(value),
                                        }))
                                    }
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue placeholder="Belum dinilai" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value={UNSCORED}>
                                            Belum dinilai
                                        </SelectItem>
                                        {LEVELS.map((value) => (
                                            <SelectItem
                                                key={value}
                                                value={String(value)}
                                            >
                                                {value}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </section>
    );
}

/**
 * The master sheet: every aspect averaged across the assessors who scored it.
 */
function RecapPanel({
    assessment,
    recap,
    printUrl,
    akumulasiUrl,
}: {
    assessment: Assessment;
    recap: {
        aspects: RecapAspect[];
        overall_average: number | null;
        scored: number;
        total: number;
    };
    printUrl: string;
    akumulasiUrl: string;
}) {
    const bastpFormatted = assessment.bastp_date
        ? formatDate(assessment.bastp_date)
        : '-';

    const akumulasiMessage = [
        'Yth Bapak/Ibu.',
        '',
        'Berikut Formulir Penilaian Kinerja Penyedia Barang dan Jasa:',
        `Pekerjaan: ${assessment.project}`,
        `Penyedia: ${assessment.vendor_name}`,
        `Tanggal Kontrak: ${assessment.po_date ? formatDate(assessment.po_date) : '-'}`,
        assessment.amendment_number
            ? `Amandemen: ${assessment.amendment_number}`
            : null,
        `Tanggal BASTP: ${bastpFormatted}`,
        `Denda: ${assessment.has_penalty ? 'Ada' : 'Tidak Ada'}`,
        'Lembar : Akumulasi',
        '',
        'Silahkan buka tautan berikut untuk mendownload hasil penilaian :',
        akumulasiUrl,
        '',
        'Terima kasih.',
        'Tim Pengadaan',
        'PT PLN Nusantara Power UP Kendari',
    ]
        .filter(Boolean)
        .join('\n');

    const akumulasiWhatsappUrl = `https://wa.me/628114091582?text=${encodeURIComponent(akumulasiMessage)}`;

    return (
        <section className="rounded-md border border-border bg-card">
            <header className="flex flex-col gap-3 border-b border-border p-4 lg:flex-row lg:items-center lg:justify-between">
                <div className="space-y-1">
                    <h2 className="text-sm font-semibold">
                        Akumulasi Hasil Penilaian
                    </h2>
                    <p className="text-xs text-muted-foreground">
                        Nilai tiap aspek adalah rata-rata dari seluruh penilai
                        yang mengisinya. Aspek yang belum dinilai tidak
                        dihitung.
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <Button asChild variant="outline">
                        <a href={printUrl} target="_blank">
                            <Printer className="size-4" />
                            Cetak Sertifikat
                        </a>
                    </Button>
                    <Button
                        asChild
                        className="bg-green-600 text-white hover:bg-green-700"
                    >
                        <a href={akumulasiWhatsappUrl} target="_blank">
                            <MessageCircle className="size-4" />
                            Kirim ke Pengadaan
                        </a>
                    </Button>
                </div>
            </header>

            <Table>
                <TableHeader className="bg-muted/60">
                    <TableRow className="hover:bg-transparent">
                        <TableHead>Aspek Penilaian</TableHead>
                        <TableHead>Penilai</TableHead>
                        <TableHead className="w-28 text-center">
                            Nilai
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {recap.aspects.map((aspect) => (
                        <TableRow key={aspect.aspect_id}>
                            <TableCell className="align-top font-medium">
                                {aspect.name}
                            </TableCell>
                            <TableCell className="align-top text-xs text-muted-foreground">
                                {aspect.contributors.length === 0 ? (
                                    <span className="text-amber-700 dark:text-amber-400">
                                        Belum ada yang menilai
                                    </span>
                                ) : (
                                    aspect.contributors
                                        .map(
                                            (row) =>
                                                `${row.form}: ${row.level}`,
                                        )
                                        .join(' · ')
                                )}
                                {aspect.pending > 0 &&
                                    aspect.contributors.length > 0 && (
                                        <span className="ml-1 text-amber-700 dark:text-amber-400">
                                            · {aspect.pending} penilai belum
                                            mengisi
                                        </span>
                                    )}
                            </TableCell>
                            <TableCell className="tabular text-center align-top font-semibold">
                                {level(aspect.average)}
                            </TableCell>
                        </TableRow>
                    ))}
                    <TableRow className="bg-muted/40 hover:bg-muted/40">
                        <TableCell className="font-semibold" colSpan={2}>
                            Nilai Akhir
                        </TableCell>
                        <TableCell className="tabular text-center font-semibold">
                            {level(recap.overall_average)}
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </section>
    );
}

ShowVendorAssessment.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Penilaian Penyedia', href: vendorAssessments.index() },
    ],
};

function EditHeaderDialog({ assessment }: { assessment: Assessment }) {
    const [open, setOpen] = useState(false);
    const form = useForm({
        procurement_id: assessment.procurement_id,
        project: assessment.project,
        po_number: assessment.po_number ?? '',
        po_date: assessment.po_date ?? '',
        amendment_number: assessment.amendment_number ?? '',
        bastp_date: assessment.bastp_date ?? '',
        vendor_name: assessment.vendor_name,
        has_penalty: assessment.has_penalty,
        form_number: assessment.form_number,
        revision_number: assessment.revision_number,
        form_date: assessment.form_date ?? '',
        place: assessment.place,
        notes: assessment.notes ?? '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.put(vendorAssessments.update(assessment.id).url, {
            preserveScroll: true,
            onSuccess: () => setOpen(false),
        });
    };

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="outline">
                    <Edit className="mr-2 size-4" />
                    Edit Data
                </Button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>Edit Data Penilaian</DialogTitle>
                </DialogHeader>
                <form
                    onSubmit={submit}
                    className="grid max-h-[calc(100vh-8rem)] gap-4 overflow-y-auto py-4 pr-2"
                >
                    <div className="grid gap-4 md:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="project">Pekerjaan</Label>
                            <Input
                                id="project"
                                value={form.data.project}
                                onChange={(e) =>
                                    form.setData('project', e.target.value)
                                }
                            />
                            <InputError message={form.errors.project} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="vendor_name">Penyedia</Label>
                            <Input
                                id="vendor_name"
                                value={form.data.vendor_name}
                                onChange={(e) =>
                                    form.setData('vendor_name', e.target.value)
                                }
                            />
                            <InputError message={form.errors.vendor_name} />
                        </div>
                    </div>

                    <div className="grid gap-4 md:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="po_number">No Kontrak</Label>
                            <Input
                                id="po_number"
                                value={form.data.po_number}
                                onChange={(e) =>
                                    form.setData('po_number', e.target.value)
                                }
                            />
                            <InputError message={form.errors.po_number} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="po_date">Tanggal Kontrak</Label>
                            <Input
                                id="po_date"
                                type="date"
                                value={form.data.po_date}
                                onChange={(e) =>
                                    form.setData('po_date', e.target.value)
                                }
                                className="tabular"
                            />
                            <InputError message={form.errors.po_date} />
                        </div>
                    </div>

                    <div className="grid gap-4 md:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="amendment_number">
                                Nomor Amandemen
                            </Label>
                            <Input
                                id="amendment_number"
                                value={form.data.amendment_number}
                                onChange={(e) =>
                                    form.setData(
                                        'amendment_number',
                                        e.target.value,
                                    )
                                }
                                placeholder="Contoh: AMD-01, dll (opsional)"
                            />
                            <InputError
                                message={form.errors.amendment_number}
                            />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="bastp_date">Tgl BASTP</Label>
                            <Input
                                id="bastp_date"
                                type="date"
                                value={form.data.bastp_date}
                                onChange={(e) =>
                                    form.setData('bastp_date', e.target.value)
                                }
                                className="tabular"
                            />
                            <InputError message={form.errors.bastp_date} />
                        </div>
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="has_penalty_edit">Denda</Label>
                        <Select
                            value={form.data.has_penalty ? 'ada' : 'tidak'}
                            onValueChange={(v) =>
                                form.setData('has_penalty', v === 'ada')
                            }
                        >
                            <SelectTrigger id="has_penalty_edit">
                                <SelectValue placeholder="Pilih denda" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="ada">Ada Denda</SelectItem>
                                <SelectItem value="tidak">
                                    Tidak Ada Denda
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError message={form.errors.has_penalty} />
                    </div>

                    <div className="grid gap-4 md:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="form_number">Nomor Formulir</Label>
                            <Input
                                id="form_number"
                                value={form.data.form_number}
                                onChange={(e) =>
                                    form.setData('form_number', e.target.value)
                                }
                                className="tabular"
                            />
                            <InputError message={form.errors.form_number} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="revision_number">
                                Nomor Revisi
                            </Label>
                            <Input
                                id="revision_number"
                                value={form.data.revision_number}
                                onChange={(e) =>
                                    form.setData(
                                        'revision_number',
                                        e.target.value,
                                    )
                                }
                                className="tabular"
                            />
                            <InputError message={form.errors.revision_number} />
                        </div>
                    </div>

                    <div className="grid gap-4 md:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="form_date">Tanggal Formulir</Label>
                            <Input
                                id="form_date"
                                type="date"
                                value={form.data.form_date}
                                onChange={(e) =>
                                    form.setData('form_date', e.target.value)
                                }
                                className="tabular"
                            />
                            <InputError message={form.errors.form_date} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="place">
                                Tempat Penandatanganan
                            </Label>
                            <Input
                                id="place"
                                value={form.data.place}
                                onChange={(e) =>
                                    form.setData('place', e.target.value)
                                }
                            />
                            <InputError message={form.errors.place} />
                        </div>
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="notes">Catatan</Label>
                        <textarea
                            id="notes"
                            rows={3}
                            className="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-hidden disabled:cursor-not-allowed disabled:opacity-50"
                            value={form.data.notes}
                            onChange={(e) =>
                                form.setData('notes', e.target.value)
                            }
                        />
                        <InputError message={form.errors.notes} />
                    </div>
                    <div className="flex justify-end pt-4">
                        <Button type="submit" disabled={form.processing}>
                            Simpan
                        </Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    );
}
