import { Head, Link } from '@inertiajs/react';
import {
    ArrowLeft,
    CheckCircle2,
    ChevronRight,
    Circle,
    Clock,
    Eye,
    History,
    Lock,
} from 'lucide-react';
import { PageHeader } from '@/components/page-header';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { formatDate, formatDateTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import ulMonitoring from '@/routes/ul-monitoring';
import type { StatusCategory } from '@/types';

type StageItem = {
    id: string;
    order: number;
    name: string;
    is_required: boolean;
    is_completed: boolean;
    completed_at: string | null;
    document_status: string | null;
};

type StagePayload = {
    key: string;
    label: string;
    state: 'done' | 'active' | 'pending';
    status_label: string;
    completed_count: number;
    total_count: number;
    items: StageItem[];
};

type ProcurementSummary = {
    id: number;
    number: string;
    name: string;
    target_units: string;
    work_director: string | null;
    method: string | null;
    contract_type: string | null;
    planner: string | null;
    executor: string | null;
    target_completion_date: string | null;
    stage: string;
    stage_label: string;
    progress_status: {
        name: string;
        category: StatusCategory;
    };
    is_cancelled: boolean;
    completed_at: string | null;
};

type StatusHistoryItem = {
    id: number;
    status_name: string;
    changed_at: string | null;
};

function documentStatusBadgeClass(status: string): string {
    if (status === 'Tervalidasi' || status === 'Sudah diunggah') {
        return 'bg-status-selesai-surface text-status-selesai';
    }

    if (status === 'Draft') {
        return 'bg-status-berjalan-surface text-status-berjalan';
    }

    return 'bg-status-pending-surface text-status-pending';
}

export default function UlMonitoringShow({
    scopeLabel,
    procurement,
    stages,
    statusHistory,
}: {
    ulGroup: { value: string; label: string } | null;
    scopeLabel: string;
    procurement: ProcurementSummary;
    stages: StagePayload[];
    statusHistory: StatusHistoryItem[];
}) {
    const activeStageKey =
        stages.find((stage) => stage.state === 'active')?.key ??
        stages[stages.length - 1]?.key ??
        'usulan';

    return (
        <>
            <Head title={`Progres ${procurement.number}`} />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <div className="flex items-center gap-2">
                    <Button asChild size="sm" variant="ghost">
                        <Link href={ulMonitoring.index()}>
                            <ArrowLeft className="size-4" />
                            Kembali ke Daftar
                        </Link>
                    </Button>
                </div>

                <PageHeader
                    eyebrow={`${procurement.number}${scopeLabel ? ` · ${scopeLabel}` : ''}`}
                    title={procurement.name}
                    description={`Tahap saat ini: ${procurement.stage_label}`}
                    actions={
                        <>
                            <StatusBadge
                                label={procurement.progress_status.name}
                                category={procurement.progress_status.category}
                            />
                            <span className="inline-flex items-center gap-1.5 rounded-md border border-border bg-secondary/70 px-3 py-1.5 text-xs font-medium text-secondary-foreground">
                                <Eye className="size-3.5 text-primary" />
                                Tanpa akses berkas
                            </span>
                        </>
                    }
                />

                <div className="flex items-start gap-2.5 rounded-md border border-l-2 border-border border-l-primary bg-card px-4 py-3 text-xs text-muted-foreground">
                    <Lock className="mt-0.5 size-3.5 shrink-0 text-primary" />
                    <p>
                        Akun Pemantau UL hanya menampilkan posisi tahapan
                        pengadaan dan status kelengkapan checklist dokumen tanpa
                        akses untuk melihat maupun mengunduh berkas.
                    </p>
                </div>

                <section className="rounded-md border border-border bg-card p-4">
                    <p className="section-label mb-3">Ringkasan Identitas</p>
                    <dl className="grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-4">
                        <MetaItem
                            label="Unit Tujuan"
                            value={procurement.target_units}
                        />
                        <MetaItem
                            label="Direksi Pekerjaan"
                            value={procurement.work_director ?? '—'}
                        />
                        <MetaItem
                            label="Metode / Jenis Kontrak"
                            value={
                                [procurement.method, procurement.contract_type]
                                    .filter(Boolean)
                                    .join(' · ') || '—'
                            }
                        />
                        <MetaItem
                            label="Target Selesai"
                            value={
                                procurement.target_completion_date
                                    ? formatDate(
                                          procurement.target_completion_date,
                                      )
                                    : '—'
                            }
                        />
                        <MetaItem
                            label="PIC Perencana"
                            value={procurement.planner ?? 'Belum ditunjuk'}
                        />
                        <MetaItem
                            label="PIC Pelaksana"
                            value={procurement.executor ?? 'Belum ditunjuk'}
                        />
                        <MetaItem
                            label="Status Progres"
                            value={procurement.progress_status.name}
                        />
                        <MetaItem
                            label="Selesai"
                            value={
                                procurement.completed_at
                                    ? formatDateTime(procurement.completed_at)
                                    : 'Belum selesai'
                            }
                        />
                    </dl>
                </section>

                <section className="grid gap-2 sm:grid-cols-2 lg:grid-cols-5">
                    {stages.map((stage, index) => {
                        const percent =
                            stage.total_count > 0
                                ? Math.round(
                                      (stage.completed_count /
                                          stage.total_count) *
                                          100,
                                  )
                                : stage.state === 'done'
                                  ? 100
                                  : 0;

                        return (
                            <div
                                key={stage.key}
                                className={cn(
                                    'relative flex flex-col gap-2 rounded-md border bg-card p-3',
                                    stage.state === 'active'
                                        ? 'border-primary ring-1 ring-primary'
                                        : 'border-border',
                                    stage.state === 'pending' && 'opacity-70',
                                )}
                            >
                                <div className="flex items-center justify-between gap-2">
                                    <div className="flex items-center gap-2">
                                        <span
                                            className={cn(
                                                'flex size-5 items-center justify-center rounded-full border text-[0.625rem] font-semibold',
                                                stage.state === 'done'
                                                    ? 'border-status-selesai bg-status-selesai-surface text-status-selesai'
                                                    : stage.state === 'active'
                                                      ? 'border-primary bg-primary text-primary-foreground'
                                                      : 'border-border text-muted-foreground',
                                            )}
                                        >
                                            {index + 1}
                                        </span>
                                        <span className="text-xs font-semibold text-foreground">
                                            {stage.label}
                                        </span>
                                    </div>
                                    {index < stages.length - 1 && (
                                        <ChevronRight className="hidden size-3.5 text-muted-foreground lg:block" />
                                    )}
                                </div>

                                <div className="flex items-baseline justify-between gap-2">
                                    <span className="tabular text-xl font-semibold text-foreground">
                                        {stage.completed_count}/
                                        {stage.total_count}
                                    </span>
                                    <span className="tabular text-xs text-muted-foreground">
                                        {percent}%
                                    </span>
                                </div>

                                <div className="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                                    <div
                                        className={cn(
                                            'h-full rounded-full transition-[width]',
                                            stage.state === 'done'
                                                ? 'bg-status-selesai'
                                                : 'bg-primary',
                                        )}
                                        style={{ width: `${percent}%` }}
                                    />
                                </div>

                                <p className="truncate text-[11px] text-muted-foreground">
                                    {stage.status_label}
                                </p>
                            </div>
                        );
                    })}
                </section>

                <div className="grid gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
                    <section className="rounded-md border border-border bg-card p-4">
                        <Tabs defaultValue={activeStageKey}>
                            <TabsList className="w-full justify-start overflow-x-auto overflow-y-hidden">
                                {stages.map((stage) => (
                                    <TabsTrigger
                                        key={stage.key}
                                        value={stage.key}
                                    >
                                        {stage.label} ({stage.completed_count}/
                                        {stage.total_count})
                                    </TabsTrigger>
                                ))}
                            </TabsList>

                            {stages.map((stage) => (
                                <TabsContent
                                    key={stage.key}
                                    value={stage.key}
                                    className="mt-4"
                                >
                                    <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <h2 className="text-sm font-semibold text-foreground">
                                                Checklist Tahap {stage.label}
                                            </h2>
                                            <p className="text-xs text-muted-foreground">
                                                Status persetujuan:{' '}
                                                {stage.status_label}
                                            </p>
                                        </div>
                                        <span className="tabular text-xs text-muted-foreground">
                                            {stage.completed_count} dari{' '}
                                            {stage.total_count} item wajib
                                            selesai
                                        </span>
                                    </div>

                                    {stage.items.length === 0 ? (
                                        <p className="rounded-md border border-dashed border-border px-4 py-8 text-center text-sm text-muted-foreground">
                                            Belum ada item checklist pada tahap
                                            ini.
                                        </p>
                                    ) : (
                                        <ul className="divide-y divide-border rounded-md border border-border">
                                            {stage.items.map((item) => (
                                                <li
                                                    key={item.id}
                                                    className="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
                                                >
                                                    <div className="flex min-w-0 items-start gap-3">
                                                        {item.is_completed ? (
                                                            <CheckCircle2 className="mt-0.5 size-4 shrink-0 text-status-selesai" />
                                                        ) : (
                                                            <Circle className="mt-0.5 size-4 shrink-0 text-muted-foreground/60" />
                                                        )}
                                                        <div className="min-w-0">
                                                            <p className="text-sm font-medium text-foreground">
                                                                {item.order}.{' '}
                                                                {item.name}
                                                                {!item.is_required && (
                                                                    <span className="ml-1.5 rounded-sm bg-muted px-1.5 py-0.5 text-[11px] font-normal text-muted-foreground">
                                                                        Opsional
                                                                    </span>
                                                                )}
                                                            </p>
                                                            {item.completed_at && (
                                                                <p className="mt-0.5 text-xs text-muted-foreground">
                                                                    Selesai:{' '}
                                                                    {formatDateTime(
                                                                        item.completed_at,
                                                                    )}
                                                                </p>
                                                            )}
                                                        </div>
                                                    </div>

                                                    <div className="flex shrink-0 items-center gap-2">
                                                        {item.document_status && (
                                                            <span
                                                                className={cn(
                                                                    'inline-flex items-center rounded-sm px-2 py-0.5 text-xs font-medium',
                                                                    documentStatusBadgeClass(
                                                                        item.document_status,
                                                                    ),
                                                                )}
                                                            >
                                                                {
                                                                    item.document_status
                                                                }
                                                            </span>
                                                        )}
                                                        <span
                                                            className={cn(
                                                                'inline-flex items-center rounded-sm px-2 py-0.5 text-xs font-medium',
                                                                item.is_completed
                                                                    ? 'bg-status-selesai-surface text-status-selesai'
                                                                    : 'bg-status-pending-surface text-status-pending',
                                                            )}
                                                        >
                                                            {item.is_completed
                                                                ? 'Selesai'
                                                                : 'Belum selesai'}
                                                        </span>
                                                    </div>
                                                </li>
                                            ))}
                                        </ul>
                                    )}
                                </TabsContent>
                            ))}
                        </Tabs>
                    </section>

                    <section className="rounded-md border border-border bg-card">
                        <header className="flex items-center gap-2 border-b border-border px-4 py-3">
                            <History className="size-4 text-muted-foreground" />
                            <h2 className="text-sm font-semibold text-foreground">
                                Riwayat Status Progres
                            </h2>
                        </header>
                        <div className="p-4">
                            {statusHistory.length === 0 ? (
                                <p className="py-4 text-center text-xs text-muted-foreground">
                                    Belum ada riwayat status.
                                </p>
                            ) : (
                                <ul className="space-y-3">
                                    {statusHistory.map((entry) => (
                                        <li
                                            key={entry.id}
                                            className="flex items-start gap-2.5"
                                        >
                                            <Clock className="mt-0.5 size-3.5 shrink-0 text-muted-foreground" />
                                            <div className="min-w-0">
                                                <p className="text-xs font-medium text-foreground">
                                                    {entry.status_name}
                                                </p>
                                                {entry.changed_at && (
                                                    <p className="tabular text-[11px] text-muted-foreground">
                                                        {formatDateTime(
                                                            entry.changed_at,
                                                        )}
                                                    </p>
                                                )}
                                            </div>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>
                    </section>
                </div>
            </div>
        </>
    );
}

function MetaItem({ label, value }: { label: string; value: string }) {
    return (
        <div>
            <dt className="section-label">{label}</dt>
            <dd className="mt-0.5 text-sm font-medium text-foreground">
                {value}
            </dd>
        </div>
    );
}

UlMonitoringShow.layout = {
    breadcrumbs: [
        { title: 'Pantau Pengadaan UL', href: ulMonitoring.index() },
        { title: 'Detail Progres', href: '#' },
    ],
};
