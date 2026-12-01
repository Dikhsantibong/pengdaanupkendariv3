import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    CheckCircle2,
    Download,
    ExternalLink,
    FileText,
    Paperclip,
    Pencil,
    RotateCcw,
    Send,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import { confirmAction } from '@/components/confirm-dialog';
import InputError from '@/components/input-error';
import { ProposalDocuments } from '@/components/procurement/proposal-documents';
import { withDownload } from '@/components/procurement/signed-upload-list';
import {
    formatFileSize,
    SupportingDocuments,
} from '@/components/procurement/supporting-documents';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import { formatDate, formatDateTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import { StateBadge } from '@/pages/proposals/index';
import type { ProposalRow } from '@/pages/proposals/index';
import { dashboard } from '@/routes';
import procurements from '@/routes/procurements';
import proposals from '@/routes/proposals';
import type { ProposalDocument, SupportingDocument } from '@/types';

type HistoryItem = {
    id: number;
    label: string;
    description: string;
    user: string | null;
    at: string | null;
};

type Proposal = ProposalRow & {
    procurement_method: string | null;
    budget_source: string | null;
    pr_number: string | null;
    coa_number: string | null;
    sr_number: string | null;
    wo_number: string | null;
    proposal_memo_number: string | null;
    proposal_memo_date: string | null;
    notes: string | null;
    team_leader: string | null;
    tl_reviewed_by: string | null;
    tl_reviewed_at: string | null;
    reviewed_by: string | null;
    reviewed_at: string | null;
    review_note: string | null;
    documents: ProposalDocument[];
    missing_documents: string[];
    /** Everything the proposer still owes, data and papers. */
    missing: string[];
    /** Waiting but incomplete: not yet with the TL / Asman. */
    is_held: boolean;
    /** Optional supporting documents beside the TOR and Nota Dinas. */
    attachments: SupportingDocument[];
    history: HistoryItem[];
};

/** One readable file in the viewer: a generated document or an upload. */
type ViewerItem = {
    key: string;
    name: string;
    url: string;
    previewable: boolean;
    isImage: boolean;
    meta: string;
    editUrl: string | null;
    attachmentId: number | null;
};

/** Large in-page reader for the TOR and the supporting files. */
function DocumentViewer({
    items,
    canRemove,
    proposalId,
}: {
    items: ViewerItem[];
    canRemove: boolean;
    proposalId: number;
}) {
    const [activeKey, setActiveKey] = useState(items[0]?.key ?? null);
    const active = items.find((item) => item.key === activeKey) ?? items[0];

    if (active === undefined) {
        return (
            <div className="flex h-full min-h-[50vh] flex-col items-center justify-center gap-2 rounded-lg border border-dashed border-border bg-card p-8 text-center">
                <Paperclip className="size-8 text-muted-foreground" />
                <p className="font-medium">Belum ada dokumen</p>
                <p className="max-w-sm text-sm text-muted-foreground">
                    TOR usulan ini belum tersedia. Tinjau data usulan di panel
                    samping.
                </p>
            </div>
        );
    }

    const attachmentId = active.attachmentId;

    return (
        <div className="flex h-full min-h-0 flex-col overflow-hidden rounded-lg border border-border bg-card">
            <div className="flex gap-1 overflow-x-auto border-b border-border bg-muted/40 p-1.5">
                {items.map((item) => (
                    <button
                        key={item.key}
                        type="button"
                        onClick={() => setActiveKey(item.key)}
                        className={cn(
                            'flex max-w-[16rem] shrink-0 items-center gap-1.5 rounded-md px-3 py-1.5 text-sm transition-colors',
                            item.key === active.key
                                ? 'bg-background font-medium text-foreground shadow-xs'
                                : 'text-muted-foreground hover:bg-background/60',
                        )}
                    >
                        <FileText className="size-4 shrink-0" />
                        <span className="truncate">{item.name}</span>
                    </button>
                ))}
            </div>

            <div className="flex items-center justify-between gap-3 border-b border-border px-3 py-2 text-xs text-muted-foreground">
                <span className="truncate">{active.meta}</span>
                <div className="flex shrink-0 items-center gap-1">
                    {active.editUrl !== null && (
                        <Button asChild size="sm" variant="outline">
                            <Link href={active.editUrl}>
                                <Pencil className="size-3.5" />
                                Edit TOR
                            </Link>
                        </Button>
                    )}
                    <Button asChild size="sm" variant="ghost">
                        <a href={active.url} target="_blank" rel="noreferrer">
                            <ExternalLink className="size-3.5" />
                            Buka
                        </a>
                    </Button>
                    {attachmentId !== null && (
                        <Button asChild size="sm" variant="ghost">
                            <a
                                href={withDownload(active.url)}
                                title="Unduh berkas unggahan asli"
                            >
                                <Download className="size-3.5" />
                                Unduh
                            </a>
                        </Button>
                    )}
                    {canRemove && attachmentId !== null && (
                        <Button
                            size="sm"
                            variant="ghost"
                            className="text-destructive hover:text-destructive"
                            onClick={() => {
                                void (async () => {
                                    const confirmed = await confirmAction({
                                        title: 'Hapus Dokumen Pendukung',
                                        description: `Dokumen "${active.name}" akan dihapus dari usulan ini.`,
                                        confirmLabel: 'Hapus',
                                        variant: 'destructive',
                                    });

                                    if (!confirmed) {
                                        return;
                                    }

                                    router.delete(
                                        proposals.attachments.destroy({
                                            procurement: proposalId,
                                            attachment: attachmentId,
                                        }).url,
                                        { preserveScroll: true },
                                    );
                                })();
                            }}
                        >
                            <Trash2 className="size-3.5" />
                            Hapus
                        </Button>
                    )}
                </div>
            </div>

            <div className="min-h-0 flex-1 bg-muted/30">
                {active.isImage ? (
                    <div className="flex h-full items-center justify-center overflow-auto p-4">
                        <img
                            src={active.url}
                            alt={active.name}
                            className="max-h-full max-w-full rounded shadow-sm"
                        />
                    </div>
                ) : active.previewable ? (
                    <iframe
                        key={active.key}
                        src={`${active.url}#view=FitH`}
                        title={active.name}
                        className="h-full w-full bg-white"
                    />
                ) : (
                    <div className="flex h-full flex-col items-center justify-center gap-3 p-8 text-center">
                        <FileText className="size-10 text-muted-foreground" />
                        <p className="text-sm text-muted-foreground">
                            Berkas ini tidak dapat ditampilkan di browser.
                        </p>
                        <Button asChild variant="outline">
                            <a href={active.url}>
                                <Download className="size-4" />
                                Unduh {active.name}
                            </a>
                        </Button>
                    </div>
                )}
            </div>
        </div>
    );
}

/** Approve, or return with a reason. */
function DecisionPanel({
    proposalId,
    atTeamLeader,
    finalAtTeamLeader,
}: {
    proposalId: number;
    atTeamLeader: boolean;
    /** The TL's approval sends it straight to planning. */
    finalAtTeamLeader: boolean;
}) {
    const [returning, setReturning] = useState(false);
    const form = useForm<{ decision: 'approve' | 'return'; note: string }>({
        decision: 'approve',
        note: '',
    });

    const submit = (decision: 'approve' | 'return') => {
        form.transform((data) => ({ ...data, decision }));
        form.post(proposals.decide(proposalId).url);
    };

    return (
        <section className="space-y-3 rounded-lg border-2 border-primary/30 bg-primary/5 p-4">
            <p className="text-sm font-semibold text-foreground">
                Keputusan Anda
            </p>

            {!returning ? (
                <div className="grid gap-2">
                    <Button
                        size="lg"
                        className="h-12 bg-emerald-600 text-base hover:bg-emerald-700"
                        disabled={form.processing}
                        onClick={() => submit('approve')}
                    >
                        <CheckCircle2 className="size-5" />
                        Setujui Usulan
                    </Button>
                    <Button
                        size="lg"
                        variant="outline"
                        className="h-11"
                        disabled={form.processing}
                        onClick={() => setReturning(true)}
                    >
                        <RotateCcw className="size-4" />
                        Kembalikan ke Pengusul
                    </Button>
                    <p className="text-xs text-muted-foreground">
                        {atTeamLeader
                            ? finalAtTeamLeader
                                ? 'Anda Direksi Pekerjaan bidang ini: usulan yang Anda setujui langsung masuk perencanaan untuk penunjukan PIC Perencana.'
                                : 'Usulan yang Anda setujui diteruskan ke Asman bidang untuk persetujuan akhir.'
                            : 'Usulan yang disetujui langsung masuk perencanaan untuk penunjukan PIC Perencana.'}
                    </p>
                </div>
            ) : (
                <div className="grid gap-2">
                    <label htmlFor="note" className="text-sm font-medium">
                        Apa yang perlu diperbaiki?
                    </label>
                    <Textarea
                        id="note"
                        rows={4}
                        autoFocus
                        value={form.data.note}
                        onChange={(event) =>
                            form.setData('note', event.target.value)
                        }
                        placeholder="Contoh: lengkapi spesifikasi teknis dan lampirkan foto kondisi peralatan."
                    />
                    <InputError message={form.errors.note} />
                    <div className="flex gap-2">
                        <Button
                            className="flex-1"
                            variant="destructive"
                            disabled={form.processing}
                            onClick={() => submit('return')}
                        >
                            Kembalikan
                        </Button>
                        <Button
                            variant="ghost"
                            onClick={() => {
                                setReturning(false);
                                form.clearErrors();
                            }}
                        >
                            Batal
                        </Button>
                    </div>
                </div>
            )}
        </section>
    );
}

export default function ProposalShow({
    proposal,
    can,
}: {
    proposal: Proposal;
    can: {
        approve: boolean;
        approveIsFinal: boolean;
        revise: boolean;
        editDocuments: boolean;
        openProcurement: boolean;
    };
}) {
    const viewerItems: ViewerItem[] = [
        ...proposal.documents.flatMap((document) => [
            ...(document.preview_url !== null && document.uploads.length === 0
                ? [
                      {
                          key: `draft-${document.type_id}`,
                          name: `${document.type_name} (draf)`,
                          url: document.preview_url,
                          previewable: true,
                          isImage: false,
                          meta: 'Draf dari template TOR',
                          editUrl:
                              can.editDocuments && document.id !== null
                                  ? procurements.documents.edit({
                                        procurement: proposal.id,
                                        document: document.id,
                                    }).url
                                  : null,
                          attachmentId: null,
                      },
                  ]
                : []),
            ...document.uploads.map((upload) => ({
                key: `upload-${upload.id}`,
                name: `${document.type_name} · ${upload.file_name}`,
                url: upload.url,
                previewable: true,
                isImage: upload.is_image,
                meta: `${formatFileSize(upload.size)}${upload.uploaded_by ? ` · diunggah ${upload.uploaded_by}` : ''}`,
                editUrl: null,
                attachmentId: null,
            })),
        ]),
        ...proposal.attachments.map((file) => ({
            key: `attachment-${file.id}`,
            name: `Pendukung · ${file.file_name}`,
            url: file.url,
            previewable: file.previewable,
            isImage: file.is_image,
            meta: `Dokumen pendukung · ${formatFileSize(file.size)}${file.uploaded_by ? ` · diunggah ${file.uploaded_by}` : ''}`,
            editUrl: null,
            attachmentId: file.id,
        })),
    ];

    const awaitingDecision =
        proposal.state === 'menunggu_persetujuan_tl' ||
        proposal.state === 'menunggu_persetujuan';

    const details: Array<[string, string | null]> = [
        ['Bidang / Direksi Pekerjaan', proposal.division],
        [
            'Persetujuan TL',
            proposal.tl_reviewed_by
                ? `${proposal.tl_reviewed_by} · ${formatDateTime(proposal.tl_reviewed_at)}`
                : (proposal.team_leader ??
                  'Tanpa TL (langsung ke Direksi Pekerjaan)'),
        ],
        [
            'Pengusul',
            [proposal.proposer, proposal.proposer_position]
                .filter(Boolean)
                .join(' · ') || null,
        ],
        ['Unit Tujuan', proposal.target_units || null],
        ['Sumber Anggaran', proposal.budget_source],
        ['Nomor PRK', proposal.prk_number],
        ['Nomor PR', proposal.pr_number],
        ['Nomor COA', proposal.coa_number],
        ['Nomor SR', proposal.sr_number],
        ['Nomor WO', proposal.wo_number],
        [
            'Nota Dinas Usulan',
            proposal.proposal_memo_number
                ? `${proposal.proposal_memo_number}${proposal.proposal_memo_date ? ` · ${formatDate(proposal.proposal_memo_date)}` : ''}`
                : null,
        ],
        ['Diajukan', formatDateTime(proposal.submitted_at)],
    ];

    return (
        <>
            <Head title={`Usulan ${proposal.name}`} />

            <div className="flex w-full flex-col gap-4 p-4 md:p-6 lg:h-[calc(100svh-4rem)] lg:min-h-[640px]">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="flex min-w-0 items-center gap-3">
                        <Button variant="ghost" size="icon" asChild>
                            <Link
                                href={proposals.index().url}
                                aria-label="Kembali ke daftar usulan"
                            >
                                <ArrowLeft className="size-5" />
                            </Link>
                        </Button>
                        <div className="min-w-0">
                            <p className="section-label">
                                Tinjau Usulan Pekerjaan
                            </p>
                            <h1 className="truncate text-xl font-semibold tracking-tight">
                                {proposal.name}
                            </h1>
                        </div>
                    </div>
                    <StateBadge row={proposal} />
                </div>

                <div className="grid min-h-0 flex-1 gap-4 lg:grid-cols-[minmax(0,1fr)_24rem]">
                    <div className="min-h-[60vh] lg:min-h-0">
                        <DocumentViewer
                            items={viewerItems}
                            canRemove={can.revise}
                            proposalId={proposal.id}
                        />
                    </div>

                    <aside className="flex min-h-0 flex-col gap-4 lg:overflow-y-auto">
                        {can.approve && (
                            <DecisionPanel
                                proposalId={proposal.id}
                                atTeamLeader={
                                    proposal.state === 'menunggu_persetujuan_tl'
                                }
                                finalAtTeamLeader={can.approveIsFinal}
                            />
                        )}

                        {proposal.state === 'dikembalikan' && (
                            <section className="space-y-2 rounded-lg border border-red-500/30 bg-red-500/5 p-4">
                                <p className="text-sm font-semibold text-red-700 dark:text-red-400">
                                    Dikembalikan oleh{' '}
                                    {proposal.reviewed_by ??
                                        'Direksi Pekerjaan'}
                                </p>
                                <p className="text-sm whitespace-pre-line">
                                    {proposal.review_note ?? '-'}
                                </p>
                            </section>
                        )}

                        {proposal.is_held && (
                            <section className="rounded-lg border border-amber-500/30 bg-amber-500/5 p-4 text-sm">
                                <p className="font-semibold text-amber-800 dark:text-amber-300">
                                    Belum diteruskan ke TL / Asman
                                </p>
                                <p className="mt-1 text-muted-foreground">
                                    Usulan tertahan di pengusul sampai semua
                                    data lengkap. Lengkapi dulu:{' '}
                                    <b>{proposal.missing.join(', ')}</b>.
                                    Setelah lengkap, usulan otomatis diteruskan
                                    untuk disetujui.
                                </p>
                            </section>
                        )}

                        {awaitingDecision &&
                            !proposal.is_held &&
                            proposal.missing_documents.length > 0 && (
                                <section className="rounded-lg border border-amber-500/30 bg-amber-500/5 p-4 text-sm">
                                    <p className="font-semibold text-amber-800 dark:text-amber-300">
                                        Menunggu dokumen dari pengusul
                                    </p>
                                    <p className="mt-1 text-muted-foreground">
                                        Usulan baru dapat disetujui setelah{' '}
                                        <b>
                                            {proposal.missing_documents.join(
                                                ' dan ',
                                            )}
                                        </b>{' '}
                                        tervalidasi diunggah.
                                    </p>
                                </section>
                            )}

                        {can.revise && (
                            <ProposalDocuments
                                procurementId={proposal.id}
                                proposer={proposal.proposer ?? 'Pengusul'}
                                documents={proposal.documents}
                                canManage={can.editDocuments}
                            />
                        )}

                        <SupportingDocuments
                            procurementId={proposal.id}
                            documents={proposal.attachments}
                            canManage={can.revise}
                        />

                        {can.revise && (
                            <section className="grid gap-2 rounded-lg border border-border bg-card p-4">
                                <p className="text-sm font-semibold">
                                    Perbaiki Usulan
                                </p>
                                <Button asChild variant="outline">
                                    <Link
                                        href={
                                            procurements.edit(proposal.id).url
                                        }
                                    >
                                        <Pencil className="size-4" />
                                        Ubah Data Usulan
                                    </Link>
                                </Button>
                                {proposal.state === 'dikembalikan' && (
                                    <Button
                                        size="lg"
                                        className="mt-1"
                                        onClick={() =>
                                            router.post(
                                                proposals.resubmit(proposal.id)
                                                    .url,
                                            )
                                        }
                                    >
                                        <Send className="size-4" />
                                        Ajukan Ulang
                                    </Button>
                                )}
                            </section>
                        )}

                        {can.openProcurement && (
                            <Button asChild size="lg" variant="outline">
                                <Link href={procurements.show(proposal.id).url}>
                                    <ExternalLink className="size-4" />
                                    Buka Pengadaan
                                </Link>
                            </Button>
                        )}

                        <section className="rounded-lg border border-border bg-card">
                            <p className="border-b border-border px-4 py-3 text-sm font-semibold">
                                Data Usulan
                            </p>
                            <dl className="divide-y divide-border">
                                {details.map(([label, value]) => (
                                    <div
                                        key={label}
                                        className="grid grid-cols-[9rem_1fr] gap-3 px-4 py-2.5 text-sm"
                                    >
                                        <dt className="text-muted-foreground">
                                            {label}
                                        </dt>
                                        <dd className="font-medium break-words">
                                            {value ?? '-'}
                                        </dd>
                                    </div>
                                ))}
                            </dl>
                            {proposal.notes && (
                                <p className="border-t border-border px-4 py-3 text-sm whitespace-pre-line text-muted-foreground">
                                    <span className="font-medium text-foreground">
                                        Catatan:{' '}
                                    </span>
                                    {proposal.notes}
                                </p>
                            )}
                        </section>

                        {proposal.history.length > 0 && (
                            <section className="rounded-lg border border-border bg-card p-4">
                                <p className="mb-3 text-sm font-semibold">
                                    Riwayat
                                </p>
                                <ol className="space-y-3">
                                    {proposal.history.map((item) => (
                                        <li
                                            key={item.id}
                                            className="border-l-2 border-primary/40 pl-3"
                                        >
                                            <p className="text-sm font-medium">
                                                {item.label}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {item.user ?? 'Sistem'} ·{' '}
                                                {formatDateTime(item.at)}
                                            </p>
                                            {item.description && (
                                                <p className="mt-0.5 text-xs">
                                                    {item.description}
                                                </p>
                                            )}
                                        </li>
                                    ))}
                                </ol>
                            </section>
                        )}
                    </aside>
                </div>
            </div>
        </>
    );
}

ProposalShow.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Usulan Pekerjaan', href: proposals.index() },
    ],
};
