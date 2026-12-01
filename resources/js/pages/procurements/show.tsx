import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    Ban,
    FileDiff,
    MoreHorizontal,
    FileText,
    History,
    Pencil,
    Send,
    Trash2,
    Truck,
} from 'lucide-react';
import { useState } from 'react';
import { confirmAction } from '@/components/confirm-dialog';
import { PageHeader } from '@/components/page-header';
import { AmendmentTab } from '@/components/procurement/amendment-tab';
import type {
    Amendment,
    AmendmentPicOption,
    ContractArticle,
} from '@/components/procurement/amendment-tab';
import { ApprovalCard } from '@/components/procurement/approval-card';
import { ApprovalHistoryTable } from '@/components/procurement/approval-history';
import type { ApprovalHistory } from '@/components/procurement/approval-history';
import {
    ApprovalPanel,
    ApprovalStage,
    CompleteProcurementButton,
} from '@/components/procurement/approval-panel';
import type { ApprovalStageState } from '@/components/procurement/approval-panel';
import { ChecklistSteps } from '@/components/procurement/checklist-steps';
import { DeliveryOrderTab } from '@/components/procurement/delivery-order-tab';
import type { DeliveryOrders } from '@/components/procurement/delivery-order-tab';
import {
    ExecutionApproval,
    FinanceStatus,
    HandoverApproval,
    PaymentApproval,
} from '@/components/procurement/finance-card';
import type { FinanceDetail } from '@/components/procurement/finance-card';
import { IdentityPanel } from '@/components/procurement/identity-panel';
import { PicAssignmentCard } from '@/components/procurement/pic-assignment-card';
import { ProposalDocuments } from '@/components/procurement/proposal-documents';
import { openRememberedPanel } from '@/components/procurement/request-board';
import { StageStepper } from '@/components/procurement/stage-stepper';
import type { Stage } from '@/components/procurement/stage-stepper';
import {
    CancelProcurementDialog,
    StatusCard,
} from '@/components/procurement/status-card';
import type {
    StatusHistoryEntry,
    StatusJourney,
} from '@/components/procurement/status-card';
import { SupportingDocuments } from '@/components/procurement/supporting-documents';
import { DownloadAllButton } from '@/components/procurement-table';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Tabs, TabsContent } from '@/components/ui/tabs';
import { formatDateTime } from '@/lib/format';
import { dashboard } from '@/routes';
import procurements from '@/routes/procurements';
import type {
    AdjustableStage,
    ChecklistRow,
    PartnerCandidate,
    DocumentTypeOption,
    Option,
    ProcurementRow,
    ProposalDocument,
    StatusOption,
    StepSettings,
    SupportingDocument,
} from '@/types';

type ShowProps = {
    procurement: ProcurementRow;
    detail: {
        notes: string | null;
        /** When the current, automatic status applies. */
        status_rule: string | null;
        status_journey: StatusJourney;
        status_history: StatusHistoryEntry[];
        planning_review_note: string | null;
        planning_submitted_at: string | null;
        planning_reviewed_at: string | null;
        planning_reviewer: string | null;
        created_by: string | null;
        pending_required_planning: string[];
        is_planner: boolean;
        planner_name: string | null;
        planning_revision: number;
        missing_planning_data: string[];
        missing_identity_data: string[];
        finance: FinanceDetail;
        proposal_documents: {
            proposer: string;
            documents: ProposalDocument[];
            supporting: SupportingDocument[];
            can_manage_supporting: boolean;
        } | null;
    };
    checklists: {
        perencanaan: ChecklistRow[];
        pelaksanaan: ChecklistRow[];
        keuangan: ChecklistRow[];
    };
    /** Adding and removing steps on this procurement alone. */
    stepSettings: StepSettings;
    approvalHistory: ApprovalHistory;
    amendments: Amendment[];
    /** The contract's articles, while an amendment waits on Laksdan. */
    amendmentArticles: ContractArticle[];
    amendmentPicOptions?: AmendmentPicOption[];
    requestPlannerOptions?: AmendmentPicOption[];
    /** The DO tab, for a KHS SPK / PJ only. */
    deliveryOrders: DeliveryOrders | null;
    partnerCandidates: PartnerCandidate[];
    directAppointment: boolean;
    options: {
        progressStatuses: StatusOption[];
        planners: Option[];
        executors: Option[];
        contractTypes: Option[];
        selectionMethods: Option[];
        documentTypes: DocumentTypeOption[];
    };
    /** Given in the identity: the number once given, and the one offered. */
    contractNumber: { value: string | null; suggested: string | null };
    can: {
        update: boolean;
        updateContractNumber: boolean;
        startAmendment: boolean;
        startDeliveryOrder: boolean;
        manageContractItems: boolean;
        assignPic: boolean;
        assignPlanner: boolean;
        assignExecutor: boolean;
        updateStatus: boolean;
        updatePlanningIdentity: boolean;
        updatePlanningChecklist: boolean;
        updateExecutionChecklist: boolean;
        updateHandoverChecklist: boolean;
        updatePaymentChecklist: boolean;
        submitExecution: boolean;
        reviewExecution: boolean;
        submitHandover: boolean;
        reviewHandover: boolean;
        submitPayment: boolean;
        decidePayment: boolean;
        submitPlanning: boolean;
        reviewPlanning: boolean;
        revertPlanningRejection: boolean;
        complete: boolean;
        generateDocument: boolean;
        manageExecutionDocuments: boolean;
        editDocument: boolean;
    };
};

export default function ShowProcurement({
    procurement,
    detail,
    checklists,
    stepSettings,
    approvalHistory,
    amendments,
    amendmentArticles,
    amendmentPicOptions = [],
    requestPlannerOptions = [],
    deliveryOrders,
    partnerCandidates,
    directAppointment,
    options,
    contractNumber,
    can,
}: ShowProps) {
    const { url } = usePage();
    const linkedTab = new URLSearchParams(url.split('?')[1] ?? '').get('tab');
    // Renamed tabs: Keuangan became Penyerahan and Pembayaran, Aktivitas
    // became Riwayat Approval. Older links still open the right place.
    const requestedTab =
        { keuangan: 'penyerahan', aktivitas: 'riwayat' }[linkedTab ?? ''] ??
        linkedTab;
    // Open on the stage the job is in, unless a link asked for a tab.
    const initialTab =
        requestedTab ??
        {
            usulan: detail.proposal_documents ? 'usulan' : 'perencanaan',
            perencanaan: 'perencanaan',
            pelaksanaan: 'pelaksanaan',
            keuangan:
                detail.finance.handover_approval.state === 'disetujui'
                    ? 'pembayaran'
                    : 'penyerahan',
            selesai: detail.finance.paid_at ? 'pembayaran' : 'pelaksanaan',
        }[procurement.current_stage];

    const financeRows = (section: 'penyerahan' | 'pembayaran') =>
        checklists.keuangan.filter(
            (row) => (row.section ?? 'pembayaran') === section,
        );

    const [tab, setTab] = useState(initialTab);

    // The open tab rides in the address, so the page comes back to it after
    // every save.
    const changeTab = (next: string) => {
        setTab(next);
        const query = new URLSearchParams(window.location.search);
        query.set('tab', next);
        router.replace({
            url: `${window.location.pathname}?${query.toString()}`,
            preserveState: true,
            preserveScroll: true,
        });
    };

    /**
     * Where an outstanding step named beside an Ajukan button is done: its
     * own row in the stage's step table, opened in the side panel. The
     * proposal's data and papers have their own places.
     */
    const pendingAction =
        (checklistStage: 'perencanaan' | 'pelaksanaan' | 'keuangan') =>
        (name: string): (() => void) | undefined => {
            if (name.endsWith('(data identitas)')) {
                return can.update
                    ? () => router.visit(procurements.edit(procurement.id).url)
                    : undefined;
            }

            if (name.endsWith('(tab dokumen pengguna)')) {
                if (!detail.proposal_documents) {
                    return undefined;
                }

                // The proposal paper itself, opened on its own tab.
                const paper = detail.proposal_documents.documents.find(
                    (document) => name.startsWith(`${document.type_name} (`),
                );

                return () => {
                    if (paper) {
                        openRememberedPanel(
                            `proposal:${procurement.id}`,
                            paper.type_id,
                        );
                    }

                    changeTab('usulan');
                };
            }

            const row = checklists[checklistStage].find(
                (candidate) => candidate.name === name,
            );

            if (row === undefined) {
                return undefined;
            }

            const target =
                checklistStage === 'keuangan'
                    ? (row.section ?? 'pembayaran')
                    : checklistStage;

            return () => {
                openRememberedPanel(`checklist:${procurement.id}`, row.id);
                changeTab(target);
            };
        };

    /** "5/8 langkah": the required steps of a checklist, done of all. */
    const stepManagerFor = (stage: AdjustableStage) => ({
        stage,
        canManage: stepSettings.can[stage],
        hasRight: stepSettings.hasRight,
        removed: stepSettings.removed[stage],
        available: stepSettings.available[stage],
        suggestions: stepSettings.suggestions[stage],
    });

    const progressOf = (rows: ChecklistRow[]): string => {
        const required = rows.filter((row) => !row.is_optional);

        return `${required.filter((row) => row.is_completed).length}/${required.length} langkah`;
    };

    const planningApproved =
        procurement.planning_approval_state === 'disetujui';
    const execution = detail.finance.execution_approval;
    const handedOver = detail.finance.submitted_at !== null;
    const paid = detail.finance.paid_at !== null;
    const handoverRows = financeRows('penyerahan');
    const handover = detail.finance.handover_approval;
    const payment = detail.finance.payment_approval;
    const handoverDone = handover.state === 'disetujui';
    const stage = procurement.current_stage;

    // The stages in their order, each with where it stands.
    const stages: Stage[] = [
        ...(detail.proposal_documents
            ? [
                  {
                      value: 'usulan',
                      label: 'Usulan',
                      state:
                          stage === 'usulan'
                              ? ('current' as const)
                              : ('done' as const),
                      summary: `${detail.proposal_documents.documents.filter((document) => document.is_signed).length}/${detail.proposal_documents.documents.length} dokumen`,
                  },
              ]
            : []),
        {
            value: 'perencanaan',
            label: 'Perencanaan',
            state: planningApproved
                ? 'done'
                : stage === 'perencanaan'
                  ? 'current'
                  : 'todo',
            summary: planningApproved
                ? 'Disetujui TL ICC'
                : procurement.planning_approval_state === 'menunggu_persetujuan'
                  ? 'Menunggu TL ICC'
                  : procurement.planning_approval_state === 'ditolak'
                    ? 'Dikembalikan'
                    : progressOf(checklists.perencanaan),
            attention: can.submitPlanning || can.reviewPlanning,
        },
        {
            value: 'pelaksanaan',
            label: 'Pelaksanaan',
            state: !planningApproved
                ? 'locked'
                : handedOver
                  ? 'done'
                  : 'current',
            summary: !planningApproved
                ? 'Terkunci'
                : handedOver
                  ? 'Disetujui TL Pengadaan'
                  : execution.state === 'menunggu_persetujuan'
                    ? 'Menunggu TL Pengadaan'
                    : execution.state === 'ditolak'
                      ? 'Dikembalikan'
                      : progressOf(checklists.pelaksanaan),
            attention: can.submitExecution || can.reviewExecution,
        },
        {
            value: 'penyerahan',
            label: 'Penyerahan',
            state: !handedOver ? 'locked' : handoverDone ? 'done' : 'current',
            summary: !handedOver
                ? 'Terkunci'
                : handoverDone
                  ? 'Disetujui TL Pengadaan'
                  : handover.state === 'menunggu_persetujuan'
                    ? 'Menunggu TL Pengadaan'
                    : handover.state === 'ditolak'
                      ? 'Dikembalikan'
                      : progressOf(handoverRows),
            attention: can.submitHandover || can.reviewHandover,
        },
        {
            value: 'pembayaran',
            label: 'Pembayaran',
            state: !handoverDone ? 'locked' : paid ? 'done' : 'current',
            summary: !handoverDone
                ? 'Terkunci'
                : paid
                  ? 'Lunas'
                  : payment.state === 'menunggu_tl'
                    ? 'Menunggu TL Keuangan'
                    : payment.state === 'menunggu_asman'
                      ? 'Menunggu Asman'
                      : payment.state === 'dikembalikan'
                        ? 'Dikembalikan'
                        : progressOf(financeRows('pembayaran')),
            attention: can.submitPayment || can.decidePayment,
        },
    ];

    const [cancelling, setCancelling] = useState(false);
    const isCancelled = procurement.status.category === 'batal';

    const planningApproval: { state: ApprovalStageState; summary: string } =
        planningApproved
            ? {
                  state: 'done',
                  summary: `Disetujui ${formatDateTime(detail.planning_reviewed_at)}${detail.planning_reviewer ? ` · ${detail.planning_reviewer}` : ''}`,
              }
            : procurement.planning_approval_state === 'menunggu_persetujuan'
              ? { state: 'waiting', summary: 'Menunggu persetujuan TL ICC' }
              : procurement.planning_approval_state === 'ditolak'
                ? { state: 'returned', summary: 'Dikembalikan untuk revisi' }
                : {
                      state: 'active',
                      summary: can.submitPlanning
                          ? 'Siap diajukan ke TL ICC'
                          : detail.pending_required_planning.length > 0
                            ? `Belum diajukan · ${detail.pending_required_planning.length} hal belum selesai`
                            : 'Belum diajukan',
                  };

    const executionApproval: { state: ApprovalStageState; summary: string } =
        !planningApproved
            ? {
                  state: 'locked',
                  summary: 'Terbuka setelah perencanaan disetujui',
              }
            : handedOver
              ? {
                    state: 'done',
                    summary: `Disetujui, diteruskan ke Penyerahan ${formatDateTime(detail.finance.submitted_at)}`,
                }
              : execution.state === 'menunggu_persetujuan'
                ? {
                      state: 'waiting',
                      summary: 'Menunggu persetujuan TL Pengadaan',
                  }
                : execution.state === 'ditolak'
                  ? { state: 'returned', summary: 'Dikembalikan untuk revisi' }
                  : {
                        state: 'active',
                        summary: can.submitExecution
                            ? 'Siap diajukan ke TL Pengadaan'
                            : detail.finance.pending_execution.length > 0
                              ? `Belum diajukan · ${detail.finance.pending_execution.length} langkah belum selesai`
                              : 'Belum diajukan',
                    };

    const handoverApproval: { state: ApprovalStageState; summary: string } =
        !handedOver
            ? {
                  state: 'locked',
                  summary: 'Terbuka setelah pelaksanaan disetujui',
              }
            : handoverDone
              ? {
                    state: 'done',
                    summary: `Disetujui ${formatDateTime(handover.reviewed_at)}${handover.reviewer ? ` · ${handover.reviewer}` : ''}`,
                }
              : handover.state === 'menunggu_persetujuan'
                ? {
                      state: 'waiting',
                      summary: 'Menunggu persetujuan TL Pengadaan',
                  }
                : handover.state === 'ditolak'
                  ? { state: 'returned', summary: 'Dikembalikan untuk revisi' }
                  : {
                        state: 'active',
                        summary: can.submitHandover
                            ? 'Siap diajukan ke TL Pengadaan'
                            : handover.pending.length > 0
                              ? `Belum diajukan · ${handover.pending.length} berkas belum lengkap`
                              : 'Belum diajukan',
                    };

    const paymentApproval: { state: ApprovalStageState; summary: string } =
        !handoverDone
            ? {
                  state: 'locked',
                  summary: 'Terbuka setelah penyerahan disetujui',
              }
            : paid
              ? {
                    state: 'done',
                    summary: `Lunas ${formatDateTime(detail.finance.paid_at)}`,
                }
              : payment.state === 'menunggu_tl'
                ? {
                      state: 'waiting',
                      summary: `Menunggu TL Keuangan${payment.team_leader ? ` · ${payment.team_leader}` : ''}`,
                  }
                : payment.state === 'menunggu_asman'
                  ? { state: 'waiting', summary: 'Menunggu persetujuan Asman' }
                  : payment.state === 'dikembalikan'
                    ? {
                          state: 'returned',
                          summary: 'Dikembalikan untuk revisi',
                      }
                    : {
                          state: 'active',
                          summary: can.submitPayment
                              ? 'Siap diajukan'
                              : payment.pending.length > 0
                                ? `Belum diajukan · ${payment.pending.length} berkas belum lengkap`
                                : 'Belum diajukan',
                      };

    // The approval the user can act on now, for the shortcut on a phone,
    // where the side column sits below the long tables.
    const approvalTask = can.submitPlanning
        ? 'Perencanaan siap diajukan ke TL ICC.'
        : can.reviewPlanning
          ? 'Perencanaan menunggu persetujuan Anda.'
          : can.submitExecution
            ? 'Pelaksanaan siap diajukan ke TL Pengadaan.'
            : can.reviewExecution
              ? 'Pelaksanaan menunggu persetujuan Anda.'
              : can.submitHandover
                ? 'Penyerahan siap diajukan ke TL Pengadaan.'
                : can.reviewHandover
                  ? 'Penyerahan menunggu persetujuan Anda.'
                  : can.submitPayment
                    ? 'Pembayaran siap diajukan.'
                    : can.decidePayment
                      ? 'Pembayaran menunggu persetujuan Anda.'
                      : null;

    const requirementsNotice =
        detail.finance.requirements_waiting_for.length > 0 ? (
            <p className="flex items-start gap-2 rounded-md border border-amber-500/30 bg-amber-500/5 px-4 py-3 text-sm">
                <AlertTriangle className="mt-0.5 size-4 shrink-0 text-amber-600" />
                <span>
                    Syarat penyerahan dan pembayaran mengikuti kontrak pengadaan
                    ini (SPK Barang, SPK Jasa, Surat Perjanjian, atau Surat
                    Pesanan). Lengkapi dulu{' '}
                    <b>
                        {detail.finance.requirements_waiting_for.join(' dan ')}
                    </b>{' '}
                    lewat tombol Ubah Data.
                </span>
            </p>
        ) : null;

    const requirementsSource = (section: 'penyerahan' | 'pembayaran') =>
        detail.finance.requirements_waiting_for.length > 0 ? null : (
            <p className="flex items-start gap-2 rounded-md border border-border bg-muted/40 px-4 py-2.5 text-xs text-muted-foreground">
                <FileText className="mt-0.5 size-3.5 shrink-0" />
                <span>
                    {detail.finance.requirements_source[section] ? (
                        <>
                            Sebagian tahapan di sini dibaca dari{' '}
                            <b className="text-foreground">
                                {detail.finance.requirements_source[section]}
                            </b>{' '}
                            sebelum perubahan dan tetap disimpan. Tahapan{' '}
                            {section === 'penyerahan'
                                ? 'Penyerahan'
                                : 'Pembayaran'}{' '}
                            tidak lagi dibaca dari kontrak atau diambil dari
                            Data Master; tahapan baru diketik lewat tombol
                            Tambah Tahapan.
                        </>
                    ) : (
                        <>
                            Tahapan{' '}
                            {section === 'penyerahan'
                                ? 'Penyerahan'
                                : 'Pembayaran'}{' '}
                            tidak dibaca dari kontrak dan tidak diambil dari
                            Data Master. Ketik tahapan lewat tombol Tambah
                            Tahapan; isi kontrak dan tahapan yang sering dipakai
                            muncul sebagai rekomendasi.
                        </>
                    )}
                </span>
            </p>
        );

    const handoverLockedReason =
        detail.finance.submitted_at === null
            ? 'Tahap ini terbuka setelah pelaksanaan disetujui TL Pengadaan.'
            : handover.state === 'menunggu_persetujuan'
              ? 'Checklist terkunci selama penyerahan ditinjau TL Pengadaan.'
              : handoverDone
                ? 'Penyerahan sudah disetujui TL Pengadaan, sehingga berkasnya terkunci dan hanya dapat dilihat.'
                : 'Berkas Penyerahan diunggah oleh PIC Pelaksana pengadaan ini atau TL Pengadaan.';

    const paymentLockedReason =
        detail.finance.paid_at !== null
            ? 'Checklist terkunci karena pembayaran sudah lunas.'
            : !handoverDone
              ? 'Tahap ini terbuka setelah penyerahan disetujui TL Pengadaan.'
              : payment.state === 'menunggu_tl' ||
                  payment.state === 'menunggu_asman'
                ? 'Checklist terkunci selama pembayaran ditinjau.'
                : 'Berkas Pembayaran diunggah oleh akun Keuangan (staf Keuangan), lalu diajukan ke TL Keuangan dan Asman. Akun Anda hanya dapat melihat dan mengunduh template.';

    // Whoever has the Edit Identitas button changes the data there; the
    // inline pickers are only for the planning PIC, who has no such form.
    const editsInline = can.updatePlanningIdentity && !can.update;

    return (
        <>
            <Head title={procurement.number} />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow={procurement.number}
                    title={procurement.name}
                    description={`${procurement.target_unit} · ${procurement.work_director}`}
                    actions={
                        <>
                            <DownloadAllButton
                                procurementId={procurement.id}
                                label="Unduh Semua Dokumen (ZIP)"
                            />
                            {can.update && (
                                <Button asChild variant="outline">
                                    <Link
                                        href={procurements.edit(procurement.id)}
                                    >
                                        <Pencil className="size-4" />
                                        Edit Identitas Pengadaan
                                    </Link>
                                </Button>
                            )}
                            {(can.update ||
                                (can.updateStatus && !isCancelled)) && (
                                <DropdownMenu>
                                    <DropdownMenuTrigger asChild>
                                        <Button
                                            variant="outline"
                                            size="icon"
                                            aria-label="Tindakan lain"
                                        >
                                            <MoreHorizontal className="size-4" />
                                        </Button>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent align="end">
                                        {can.updateStatus && !isCancelled && (
                                            <DropdownMenuItem
                                                variant="destructive"
                                                onSelect={() =>
                                                    setCancelling(true)
                                                }
                                            >
                                                <Ban className="size-4" />
                                                Batalkan Pengadaan
                                            </DropdownMenuItem>
                                        )}
                                        {can.updateStatus &&
                                            !isCancelled &&
                                            can.update && (
                                                <DropdownMenuSeparator />
                                            )}
                                        {can.update && (
                                            <DropdownMenuItem
                                                variant="destructive"
                                                onSelect={() => {
                                                    void (async () => {
                                                        const confirmed =
                                                            await confirmAction(
                                                                {
                                                                    title: 'Arsipkan Pengadaan',
                                                                    description: `Pengadaan ${procurement.number} akan dipindahkan ke daftar Dibatalkan & Dihapus dan dapat dipulihkan kembali bila diperlukan.`,
                                                                    confirmLabel:
                                                                        'Arsipkan',
                                                                    variant:
                                                                        'destructive',
                                                                },
                                                            );

                                                        if (!confirmed) {
                                                            return;
                                                        }

                                                        router.delete(
                                                            procurements.destroy(
                                                                procurement.id,
                                                            ).url,
                                                        );
                                                    })();
                                                }}
                                            >
                                                <Trash2 className="size-4" />
                                                Arsipkan
                                            </DropdownMenuItem>
                                        )}
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            )}
                        </>
                    }
                />

                {/*
                 * Narrower than lg the side column falls below the long
                 * tabs, which would hide the approval buttons several screens
                 * down. There both columns dissolve into one list, ordered:
                 * identity, Persetujuan, tabs, then status and PIC.
                 */}
                <div className="grid grid-cols-[minmax(0,1fr)] gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
                    <div className="flex min-w-0 flex-col gap-5 max-lg:contents">
                        <IdentityPanel
                            procurement={procurement}
                            notes={detail.notes}
                            editsInline={editsInline}
                            contractTypes={options.contractTypes}
                            selectionMethods={options.selectionMethods}
                            candidateCount={partnerCandidates.length}
                            partnerCandidates={partnerCandidates}
                            contractNumber={contractNumber}
                            editsContractNumber={can.updateContractNumber}
                        />

                        <Tabs
                            defaultValue={initialTab}
                            value={tab}
                            onValueChange={changeTab}
                            className="max-lg:order-2"
                        >
                            <StageStepper
                                stages={stages}
                                active={tab}
                                onSelect={changeTab}
                                extras={[
                                    {
                                        value: 'amandemen',
                                        label: 'Amandemen',
                                        icon: <FileDiff className="size-3.5" />,
                                        count: amendments.length,
                                        attention: amendments.some(
                                            (amendment) =>
                                                amendment.can.update ||
                                                amendment.can.decide ||
                                                amendment.can.issue,
                                        ),
                                    },
                                    ...(deliveryOrders
                                        ? [
                                              {
                                                  value: 'do',
                                                  label: 'Delivery Order',
                                                  icon: (
                                                      <Truck className="size-3.5" />
                                                  ),
                                                  count: deliveryOrders.orders
                                                      .length,
                                                  attention:
                                                      deliveryOrders.orders.some(
                                                          (order) =>
                                                              order.can
                                                                  .request ||
                                                              order.can
                                                                  .decide ||
                                                              order.can
                                                                  .forward ||
                                                              order.can.issue,
                                                      ),
                                              },
                                          ]
                                        : []),
                                    {
                                        value: 'riwayat',
                                        label: 'Riwayat Approval',
                                        icon: <History className="size-3.5" />,
                                    },
                                ]}
                            />

                            {approvalTask !== null && (
                                <div className="flex items-center justify-between gap-3 rounded-md border border-primary/30 bg-primary/5 px-3 py-2 text-sm lg:hidden">
                                    <span>{approvalTask}</span>
                                    <Button
                                        size="sm"
                                        onClick={() =>
                                            document
                                                .getElementById(
                                                    'approval-cards',
                                                )
                                                ?.scrollIntoView({
                                                    behavior: 'smooth',
                                                    block: 'start',
                                                })
                                        }
                                    >
                                        <Send className="size-3.5" />
                                        Buka
                                    </Button>
                                </div>
                            )}

                            {detail.proposal_documents && (
                                <TabsContent
                                    value="usulan"
                                    className="space-y-3"
                                >
                                    <ProposalDocuments
                                        procurementId={procurement.id}
                                        proposer={
                                            detail.proposal_documents.proposer
                                        }
                                        documents={
                                            detail.proposal_documents.documents
                                        }
                                        canManage={can.editDocument}
                                    />
                                    <SupportingDocuments
                                        procurementId={procurement.id}
                                        documents={
                                            detail.proposal_documents.supporting
                                        }
                                        canManage={
                                            detail.proposal_documents
                                                .can_manage_supporting
                                        }
                                    />
                                </TabsContent>
                            )}

                            <TabsContent
                                value="perencanaan"
                                className="space-y-3"
                            >
                                {detail.missing_planning_data.length > 0 && (
                                    <p className="flex items-start gap-2 rounded-md border border-amber-500/30 bg-amber-500/5 px-4 py-3 text-sm">
                                        <AlertTriangle className="mt-0.5 size-4 shrink-0 text-amber-600" />
                                        <span>
                                            Usulan ini belum bisa dibuatkan
                                            dokumen perencanaan. Lengkapi dulu{' '}
                                            <b>
                                                {detail.missing_planning_data.join(
                                                    ', ',
                                                )}
                                            </b>{' '}
                                            lewat tombol Ubah Data.
                                        </span>
                                    </p>
                                )}
                                {detail.missing_identity_data.length > 0 && (
                                    <p className="flex items-start gap-2 rounded-md border border-amber-500/30 bg-amber-500/5 px-4 py-3 text-sm">
                                        <AlertTriangle className="mt-0.5 size-4 shrink-0 text-amber-600" />
                                        <span>
                                            Data identitas pengadaan belum
                                            lengkap:{' '}
                                            <b>
                                                {detail.missing_identity_data.join(
                                                    ', ',
                                                )}
                                            </b>
                                            . Perencanaan belum bisa diajukan
                                            sebelum data ini dilengkapi lewat
                                            Edit Identitas Pengadaan.
                                        </span>
                                    </p>
                                )}
                                <ChecklistSteps
                                    procurementId={procurement.id}
                                    description="Klik langkah untuk mengisi data, membuat dokumen, atau mengunggah berkas."
                                    doneMessage="Semua langkah wajib perencanaan sudah selesai dan siap diajukan ke TL ICC."
                                    submit={
                                        can.submitPlanning
                                            ? {
                                                  label: 'Ajukan ke TL ICC',
                                                  onSubmit: () =>
                                                      router.post(
                                                          procurements.approval.store(
                                                              procurement.id,
                                                          ).url,
                                                          {},
                                                          {
                                                              preserveScroll: true,
                                                          },
                                                      ),
                                              }
                                            : undefined
                                    }
                                    rows={checklists.perencanaan}
                                    editable={can.updatePlanningChecklist}
                                    canManageDocuments={can.generateDocument}
                                    lockedReason={
                                        procurement.planning_approval_state ===
                                        'disetujui'
                                            ? 'Checklist terkunci karena perencanaan sudah disetujui.'
                                            : 'Anda tidak memiliki akses untuk mengubah checklist ini.'
                                    }
                                    partnerCandidates={partnerCandidates}
                                    candidatesEditable={
                                        can.updatePlanningIdentity
                                    }
                                    directAppointment={directAppointment}
                                    stepManager={stepManagerFor('perencanaan')}
                                />
                            </TabsContent>

                            <TabsContent
                                value="pelaksanaan"
                                className="space-y-3"
                            >
                                <ChecklistSteps
                                    procurementId={procurement.id}
                                    description="Tahapan pelaksanaan pengadaan hingga masa pemeliharaan."
                                    doneMessage="Semua langkah wajib pelaksanaan sudah selesai dan siap diajukan ke TL Pengadaan."
                                    submit={
                                        can.submitExecution
                                            ? {
                                                  label: 'Ajukan ke TL Pengadaan',
                                                  onSubmit: () =>
                                                      router.post(
                                                          procurements.executionApproval.store(
                                                              procurement.id,
                                                          ).url,
                                                          {},
                                                          {
                                                              preserveScroll: true,
                                                          },
                                                      ),
                                              }
                                            : undefined
                                    }
                                    rows={checklists.pelaksanaan}
                                    editable={can.updateExecutionChecklist}
                                    stepManager={stepManagerFor('pelaksanaan')}
                                    partnerCandidates={partnerCandidates}
                                    canManageDocuments={
                                        can.manageExecutionDocuments
                                    }
                                    lockedReason={
                                        procurement.planning_approval_state !==
                                        'disetujui'
                                            ? 'Tahap pelaksanaan terbuka setelah dokumen perencanaan disetujui.'
                                            : procurement.execution_approval_state ===
                                                'menunggu_persetujuan'
                                              ? 'Checklist terkunci selama pelaksanaan ditinjau TL Pengadaan.'
                                              : 'Anda tidak memiliki akses untuk mengubah checklist ini.'
                                    }
                                />
                            </TabsContent>

                            <TabsContent
                                value="penyerahan"
                                className="space-y-3"
                            >
                                {requirementsNotice}
                                {requirementsSource('penyerahan')}
                                <ChecklistSteps
                                    procurementId={procurement.id}
                                    description="Kelengkapan dokumen penyerahan sesuai kontrak."
                                    doneMessage="Semua kelengkapan penyerahan sudah lengkap. Ajukan ke TL Pengadaan di kolom Persetujuan."
                                    rows={financeRows('penyerahan')}
                                    editable={can.updateHandoverChecklist}
                                    stepManager={stepManagerFor('penyerahan')}
                                    canManageDocuments={
                                        can.updateHandoverChecklist
                                    }
                                    lockedReason={handoverLockedReason}
                                />
                            </TabsContent>

                            <TabsContent
                                value="pembayaran"
                                className="space-y-3"
                            >
                                <FinanceStatus finance={detail.finance} />
                                {requirementsNotice}
                                {requirementsSource('pembayaran')}
                                <ChecklistSteps
                                    procurementId={procurement.id}
                                    description="Kelengkapan dokumen pembayaran untuk pemeriksaan Keuangan."
                                    doneMessage="Semua kelengkapan pembayaran sudah lengkap. Ajukan pembayaran di kolom Persetujuan."
                                    rows={financeRows('pembayaran')}
                                    editable={can.updatePaymentChecklist}
                                    stepManager={stepManagerFor('pembayaran')}
                                    canManageDocuments={
                                        can.updatePaymentChecklist
                                    }
                                    lockedReason={paymentLockedReason}
                                />
                            </TabsContent>

                            <TabsContent value="amandemen">
                                <AmendmentTab
                                    procurementId={procurement.id}
                                    amendments={amendments}
                                    canStart={can.startAmendment}
                                    articles={amendmentArticles}
                                    picOptions={amendmentPicOptions}
                                    plannerOptions={requestPlannerOptions}
                                />
                            </TabsContent>

                            {deliveryOrders && (
                                <TabsContent value="do">
                                    <DeliveryOrderTab
                                        procurementId={procurement.id}
                                        data={deliveryOrders}
                                        canStart={can.startDeliveryOrder}
                                        canManageItems={can.manageContractItems}
                                        contractValue={
                                            procurement.value_after_negotiation
                                        }
                                        picOptions={amendmentPicOptions}
                                        plannerOptions={requestPlannerOptions}
                                    />
                                </TabsContent>
                            )}

                            <TabsContent value="riwayat">
                                <ApprovalHistoryTable
                                    history={approvalHistory}
                                />
                            </TabsContent>
                        </Tabs>
                    </div>

                    {/* The side column stays in view beside the long tables. On a
                        short screen it scrolls on its own; its cards keep their full
                        height (shrink-0) so no stage or button is cut off. */}
                    <aside className="flex flex-col gap-4 max-lg:contents lg:sticky lg:top-4 lg:max-h-[calc(100svh-2rem)] lg:self-start lg:overflow-y-auto lg:overscroll-contain lg:pr-1 [&>*]:shrink-0">
                        <ApprovalPanel
                            id="approval-cards"
                            className="max-lg:order-1"
                            footer={
                                can.complete && planningApproved ? (
                                    <CompleteProcurementButton
                                        procurementId={procurement.id}
                                    />
                                ) : undefined
                            }
                        >
                            <ApprovalStage
                                title="Perencanaan"
                                state={planningApproval.state}
                                summary={planningApproval.summary}
                                defaultOpen={planningApproval.state !== 'done'}
                            >
                                <ApprovalCard
                                    embedded
                                    procurementId={procurement.id}
                                    state={procurement.planning_approval_state}
                                    stateLabel={
                                        procurement.planning_approval_label
                                    }
                                    submittedAt={detail.planning_submitted_at}
                                    reviewedAt={detail.planning_reviewed_at}
                                    reviewer={detail.planning_reviewer}
                                    reviewNote={detail.planning_review_note}
                                    canSubmit={can.submitPlanning}
                                    isPlanner={detail.is_planner}
                                    plannerName={detail.planner_name}
                                    revision={detail.planning_revision}
                                    pendingRequired={
                                        detail.pending_required_planning
                                    }
                                    canReview={can.reviewPlanning}
                                    canRevert={can.revertPlanningRejection}
                                    canComplete={false}
                                    completedAt={procurement.completed_at}
                                    pendingAction={pendingAction('perencanaan')}
                                />
                            </ApprovalStage>

                            <ApprovalStage
                                title="Pelaksanaan"
                                state={executionApproval.state}
                                summary={executionApproval.summary}
                                defaultOpen={executionApproval.state !== 'done'}
                            >
                                {planningApproved && !handedOver && (
                                    <ExecutionApproval
                                        embedded
                                        procurementId={procurement.id}
                                        finance={detail.finance}
                                        canSubmit={can.submitExecution}
                                        canReview={can.reviewExecution}
                                        planningApproved={planningApproved}
                                        pendingAction={pendingAction(
                                            'pelaksanaan',
                                        )}
                                    />
                                )}
                            </ApprovalStage>

                            <ApprovalStage
                                title="Penyerahan"
                                state={handoverApproval.state}
                                summary={handoverApproval.summary}
                                defaultOpen={
                                    handoverApproval.state !== 'done' &&
                                    handoverApproval.state !== 'locked'
                                }
                            >
                                {handedOver && !handoverDone && (
                                    <HandoverApproval
                                        procurementId={procurement.id}
                                        finance={detail.finance}
                                        canSubmit={can.submitHandover}
                                        canReview={can.reviewHandover}
                                        pendingAction={pendingAction(
                                            'keuangan',
                                        )}
                                    />
                                )}
                            </ApprovalStage>

                            <ApprovalStage
                                title="Pembayaran"
                                state={paymentApproval.state}
                                summary={paymentApproval.summary}
                                defaultOpen={
                                    paymentApproval.state !== 'done' &&
                                    paymentApproval.state !== 'locked'
                                }
                            >
                                {handoverDone && !paid && (
                                    <PaymentApproval
                                        procurementId={procurement.id}
                                        finance={detail.finance}
                                        canSubmit={can.submitPayment}
                                        canDecide={can.decidePayment}
                                        pendingAction={pendingAction(
                                            'keuangan',
                                        )}
                                    />
                                )}
                            </ApprovalStage>
                        </ApprovalPanel>

                        <div className="flex flex-col gap-4 max-lg:order-3">
                            <StatusCard
                                procurementId={procurement.id}
                                status={procurement.status}
                                rule={detail.status_rule}
                                journey={detail.status_journey}
                                history={detail.status_history}
                                editable={can.updateStatus}
                            />

                            <PicAssignmentCard
                                procurementId={procurement.id}
                                planner={procurement.planner}
                                executor={procurement.executor}
                                planners={options.planners}
                                executors={options.executors}
                                canAssignPlanner={can.assignPlanner}
                                canAssignExecutor={can.assignExecutor}
                            />
                        </div>
                    </aside>

                    <CancelProcurementDialog
                        procurementId={procurement.id}
                        open={cancelling}
                        onOpenChange={setCancelling}
                    />
                </div>
            </div>
        </>
    );
}

ShowProcurement.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Daftar Pengadaan', href: procurements.index() },
    ],
};
