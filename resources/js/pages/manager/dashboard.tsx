import { Head, Link, usePage } from '@inertiajs/react';
import {
    AlarmClock,
    ArrowRight,
    Building2,
    CalendarClock,
    CheckCircle2,
    Eye,
    FileStack,
    Hash,
    History,
    Layers,
    PlayCircle,
    Truck,
    UserCircle2,
    Wallet,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { VIZ } from '@/components/charts/chart-kit';
import {
    DashboardFilterBar,
    Panel,
    queryOf,
    visitDashboard,
} from '@/components/dashboard/analytics';
import type {
    Analytics,
    DashboardFilterState,
    FilterOptions,
    TablePage,
    TableQuery,
} from '@/components/dashboard/analytics';
import { PageHeader } from '@/components/page-header';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import {
    formatCompactCurrency,
    formatCurrency,
    formatDate,
    formatDateTime,
    formatNumber,
} from '@/lib/format';
import { cn } from '@/lib/utils';
import { AnalyticsSections } from '@/pages/dashboard';
import { dashboard } from '@/routes';
import budgetPlans from '@/routes/budget-plans';
import monitoring from '@/routes/monitoring';
import procurements from '@/routes/procurements';
import type { Auth } from '@/types';

type Step = { key: string; label: string; total: number; tone: string };

type Division = {
    id: number;
    name: string;
    total: number;
    running: number;
    completed: number;
    hpe: number;
    contract: number;
};

type BudgetRow = {
    key?: string;
    label?: string;
    name?: string;
    count: number;
    planned: number;
    realization: number;
    po?: number;
    hpe?: number;
};

type RequestCounts = {
    approval: number;
    process: number;
    waiting: number;
    issued: number;
};

type JobRef = {
    id: number;
    number: string;
    name: string;
    division: string | null;
    stage: string;
    target: string | null;
};

type ActivityRow = {
    id: number;
    description: string;
    user: string | null;
    procurement: { id: number; number: string | null; name: string | null };
    at: string | null;
};

export type ManagerOverviewData = {
    headline: {
        total: number;
        running: number;
        completed: number;
        pending: number;
        cancelled: number;
        hpeValue: number;
        contractValue: number;
        paidValue: number;
    };
    steps: Step[];
    divisions: Division[];
    budget: {
        count: number;
        planned: number;
        realization: number;
        po: number;
        unproposed: number;
        byType: BudgetRow[];
        byDivision: BudgetRow[];
    };
    requests: { amendments: RequestCounts; deliveryOrders: RequestCounts };
    payments: {
        preparing: number;
        awaitingTl: number;
        awaitingAsman: number;
        returned: number;
        paid: number;
    };
    coa: { draft: number; pending: number; active: number };
    overdue: { total: number; items: JobRef[] };
    activities: ActivityRow[];
};

type ManagerDashboardProps = {
    overview: ManagerOverviewData;
    account: { role: string; division: string | null };
    filters: DashboardFilterState;
    filterOptions: FilterOptions;
    analytics: Analytics;
    table: TablePage;
    tableQuery: TableQuery;
};

/** Semantic left-border accent for each workflow step using corporate tokens. */
const STEP_ACCENTS: Record<string, string> = {
    usulan: VIZ.grey,
    warning: VIZ.red,
    perencanaan: VIZ.sky,
    pelaksanaan: VIZ.blue,
    keuangan: VIZ.navy,
    selesai: VIZ.green,
};

/** A share as a whole percentage, safe for zero. */
function percent(part: number, whole: number): number {
    return whole > 0 ? Math.round((part / whole) * 100) : 0;
}

/**
 * The Manager UP's own dashboard: every job at every step, the budget,
 * amendments and DOs, payments and the latest activity. It only watches;
 * every job opens on its detail page.
 */
export default function ManagerDashboard(props: ManagerDashboardProps) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const {
        overview,
        account,
        filters,
        filterOptions,
        analytics,
        table,
        tableQuery,
    } = props;
    // Every panel stays mounted, only hidden, so the table and its filters
    // keep their state between tabs.
    const [tab, setTab] = useState('ringkasan');
    const [loading, setLoading] = useState(false);
    const { headline } = overview;

    const openDivision = (id: number) => {
        setTab('pengadaan');
        visitDashboard(
            queryOf(filters, tableQuery, {
                work_director_id: id,
                table_page: null,
            }),
            setLoading,
        );
    };

    return (
        <>
            <Head title="Dashboard Manager" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="SIM-SCM UP Kendari · Monitoring Manager UP"
                    title={`Selamat datang, ${auth.user.name}`}
                    description="Seluruh proses pengadaan UP Kendari"
                    actions={
                        <>
                            <span className="inline-flex items-center gap-1.5 rounded-md border border-border bg-secondary/70 px-3 py-1.5 text-xs font-medium text-secondary-foreground">
                                <Eye className="size-3.5 text-primary" />
                                Mode pantau
                            </span>
                            <span className="flex items-center gap-2 rounded-md border border-border bg-card px-3 py-1.5 text-xs">
                                <UserCircle2 className="size-4 text-muted-foreground" />
                                <span className="leading-tight">
                                    <span className="block font-semibold text-foreground">
                                        {account.role}
                                    </span>
                                    {account.division && (
                                        <span className="block text-muted-foreground">
                                            {account.division}
                                        </span>
                                    )}
                                </span>
                            </span>
                        </>
                    }
                />

                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <HeadlineKpiCard
                        icon={Layers}
                        label="Total Pengadaan"
                        value={formatNumber(headline.total)}
                        accent={VIZ.blue}
                        iconClassName="bg-primary/10 text-primary"
                        note={
                            headline.cancelled > 0
                                ? `${formatNumber(headline.cancelled)} dibatalkan`
                                : 'Seluruh tahapan'
                        }
                    />
                    <HeadlineKpiCard
                        icon={PlayCircle}
                        label="Berjalan"
                        value={formatNumber(headline.running)}
                        accent={VIZ.yellow}
                        iconClassName="bg-status-berjalan-surface text-status-berjalan"
                        note={`${formatNumber(headline.pending)} pending`}
                    />
                    <HeadlineKpiCard
                        icon={CheckCircle2}
                        label="Selesai"
                        value={formatNumber(headline.completed)}
                        accent={VIZ.green}
                        iconClassName="bg-status-selesai-surface text-status-selesai"
                        note={`${percent(headline.completed, headline.total)}% dari total`}
                    />
                    <HeadlineKpiCard
                        icon={Wallet}
                        label="Nilai Kontrak"
                        value={formatCompactCurrency(headline.contractValue)}
                        accent={VIZ.navy}
                        iconClassName="bg-secondary text-secondary-foreground"
                        note={`HPE ${formatCompactCurrency(headline.hpeValue)}`}
                        long
                    />
                </div>

                <Tabs
                    value={tab}
                    defaultValue="ringkasan"
                    onValueChange={setTab}
                >
                    <TabsList className="w-full justify-start overflow-x-auto overflow-y-hidden">
                        <TabsTrigger value="ringkasan">Ringkasan</TabsTrigger>
                        <TabsTrigger value="pengadaan">
                            Seluruh Pengadaan
                        </TabsTrigger>
                        <TabsTrigger value="anggaran">Anggaran</TabsTrigger>
                        <TabsTrigger value="bidang">Per Bidang</TabsTrigger>
                    </TabsList>

                    <div
                        role="tabpanel"
                        hidden={tab !== 'ringkasan'}
                        className="flex flex-col gap-5"
                    >
                        <ProcessFlow steps={overview.steps} />

                        <div className="grid gap-5 lg:grid-cols-3">
                            <RequestsPanel requests={overview.requests} />
                            <PaymentsPanel
                                payments={overview.payments}
                                paidValue={headline.paidValue}
                            />
                            <CoaPanel coa={overview.coa} />
                        </div>

                        <div className="grid gap-5 lg:grid-cols-2">
                            <OverduePanel overdue={overview.overdue} />
                            <ActivityPanel activities={overview.activities} />
                        </div>
                    </div>

                    <div
                        role="tabpanel"
                        hidden={tab !== 'pengadaan'}
                        className="flex flex-col gap-5"
                    >
                        <DashboardFilterBar
                            filters={filters}
                            options={filterOptions}
                            tableQuery={tableQuery}
                            loading={loading}
                            setLoading={setLoading}
                        />
                        <div
                            className={cn(
                                'flex flex-col gap-5 transition-opacity',
                                loading && 'pointer-events-none opacity-60',
                            )}
                            aria-busy={loading}
                        >
                            <AnalyticsSections
                                analytics={analytics}
                                filters={filters}
                                filterOptions={filterOptions}
                                tableQuery={tableQuery}
                                table={table}
                                setLoading={setLoading}
                                canOpenApprovals={false}
                            />
                        </div>
                    </div>

                    <div
                        role="tabpanel"
                        hidden={tab !== 'anggaran'}
                        className="flex flex-col gap-5"
                    >
                        <BudgetSection
                            budget={overview.budget}
                            canOpenBudget={
                                auth.permissions.menus['budget-plans']
                            }
                        />
                    </div>

                    <div role="tabpanel" hidden={tab !== 'bidang'}>
                        <DivisionTable
                            divisions={overview.divisions}
                            onOpen={openDivision}
                        />
                    </div>
                </Tabs>
            </div>
        </>
    );
}

function HeadlineKpiCard({
    icon: Icon,
    label,
    value,
    note,
    accent,
    iconClassName,
    long = false,
}: {
    icon: LucideIcon;
    label: string;
    value: string;
    note?: string;
    accent: string;
    iconClassName: string;
    long?: boolean;
}) {
    return (
        <section className="@container relative flex min-w-0 flex-col overflow-hidden rounded-md border border-border bg-card p-4 pt-[1.1rem]">
            <span
                className="absolute inset-x-0 top-0 h-0.5"
                style={{ backgroundColor: accent }}
            />
            <div className="flex items-start justify-between gap-3">
                <p className="section-label">{label}</p>
                <span
                    className={cn(
                        'flex size-8 shrink-0 items-center justify-center rounded-md',
                        iconClassName,
                    )}
                >
                    <Icon className="size-4" />
                </span>
            </div>
            <p
                className={cn(
                    'tabular mt-1 leading-tight font-semibold tracking-tight text-foreground',
                    long
                        ? 'text-[clamp(1.125rem,7.5cqi,1.625rem)] [overflow-wrap:anywhere]'
                        : 'text-[1.625rem]',
                )}
            >
                {value}
            </p>
            {note && (
                <p className="mt-1.5 text-xs text-muted-foreground">{note}</p>
            )}
        </section>
    );
}

function Figure({
    label,
    value,
    tone = 'text-foreground',
    surface = 'subtle',
}: {
    label: string;
    value: ReactNode;
    tone?: string;
    surface?: 'card' | 'subtle';
}) {
    return (
        <div
            className={cn(
                'rounded-md border border-border px-3 py-2.5',
                surface === 'card' ? 'bg-card' : 'bg-background',
            )}
        >
            <p className="text-xs text-muted-foreground">{label}</p>
            <p className={cn('tabular mt-0.5 text-lg font-semibold', tone)}>
                {value}
            </p>
        </div>
    );
}

/** Every step of the journey with how many jobs wait at it. */
function ProcessFlow({ steps }: { steps: Step[] }) {
    return (
        <Panel
            title="Alur Proses Pengadaan"
            description="Jumlah pekerjaan di setiap tahap saat ini"
            action={
                <Link
                    href={monitoring.index()}
                    className="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                >
                    Monitoring <ArrowRight className="size-3.5" />
                </Link>
            }
        >
            <ol className="grid gap-2 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-6">
                {steps.map((step, index) => (
                    <li
                        key={step.key}
                        className="flex flex-col justify-between rounded-md border border-l-2 border-border bg-card p-3"
                        style={{
                            borderLeftColor:
                                STEP_ACCENTS[step.tone] ?? VIZ.grey,
                        }}
                    >
                        <span className="tabular text-[11px] font-semibold text-muted-foreground">
                            {index + 1}
                        </span>
                        <span className="mt-1 text-xs leading-snug font-medium text-foreground">
                            {step.label}
                        </span>
                        <span
                            className={cn(
                                'tabular mt-2 text-2xl font-semibold',
                                step.total > 0
                                    ? 'text-foreground'
                                    : 'text-muted-foreground/55',
                            )}
                        >
                            {formatNumber(step.total)}
                        </span>
                    </li>
                ))}
            </ol>
        </Panel>
    );
}

function RequestsPanel({
    requests,
}: {
    requests: ManagerOverviewData['requests'];
}) {
    const rows: Array<{
        label: string;
        icon: LucideIcon;
        counts: RequestCounts;
        href: string;
    }> = [
        {
            label: 'Amandemen',
            icon: FileStack,
            counts: requests.amendments,
            href: monitoring.amendments().url,
        },
        {
            label: 'Delivery Order',
            icon: Truck,
            counts: requests.deliveryOrders,
            href: monitoring.deliveryOrders().url,
        },
    ];

    return (
        <Panel title="Amandemen & DO">
            <table className="w-full text-sm">
                <thead>
                    <tr className="text-left text-xs text-muted-foreground">
                        <th className="pb-2 font-medium" />
                        <th className="pb-2 text-right font-medium">
                            Approval
                        </th>
                        <th className="pb-2 text-right font-medium">Proses</th>
                        <th className="pb-2 text-right font-medium">
                            Siap terbit
                        </th>
                        <th className="pb-2 text-right font-medium">Terbit</th>
                    </tr>
                </thead>
                <tbody>
                    {rows.map((row) => (
                        <tr key={row.label} className="border-t border-border">
                            <td className="py-2">
                                <Link
                                    href={row.href}
                                    className="inline-flex items-center gap-1.5 font-medium hover:text-primary"
                                >
                                    <row.icon className="size-4 text-muted-foreground" />
                                    {row.label}
                                </Link>
                            </td>
                            <td className="py-2 text-right tabular-nums">
                                {row.counts.approval}
                            </td>
                            <td className="py-2 text-right tabular-nums">
                                {row.counts.process}
                            </td>
                            <td className="py-2 text-right font-semibold text-status-berjalan tabular-nums">
                                {row.counts.waiting}
                            </td>
                            <td className="py-2 text-right font-semibold text-status-selesai tabular-nums">
                                {row.counts.issued}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </Panel>
    );
}

function PaymentsPanel({
    payments,
    paidValue,
}: {
    payments: ManagerOverviewData['payments'];
    paidValue: number;
}) {
    return (
        <Panel title="Pembayaran">
            <div className="grid grid-cols-2 gap-2">
                <Figure label="Disiapkan Keuangan" value={payments.preparing} />
                <Figure label="Menunggu TL" value={payments.awaitingTl} />
                <Figure label="Menunggu Asman" value={payments.awaitingAsman} />
                <Figure
                    label="Dikembalikan"
                    value={payments.returned}
                    tone="text-destructive"
                />
                <div className="col-span-2">
                    <Figure
                        label={`Lunas · ${payments.paid} pekerjaan`}
                        value={formatCurrency(paidValue)}
                        tone="text-status-selesai"
                    />
                </div>
            </div>
        </Panel>
    );
}

function CoaPanel({ coa }: { coa: ManagerOverviewData['coa'] }) {
    return (
        <Panel title="Request COA">
            <div className="grid gap-2">
                <Figure label="Draft" value={coa.draft} />
                <Figure
                    label="Menunggu aktivasi Keuangan"
                    value={coa.pending}
                    tone="text-status-berjalan"
                />
                <Figure
                    label="Aktif"
                    value={coa.active}
                    tone="text-status-selesai"
                />
            </div>
        </Panel>
    );
}

function OverduePanel({
    overdue,
}: {
    overdue: ManagerOverviewData['overdue'];
}) {
    return (
        <Panel
            title="Lewat Target Selesai"
            action={
                <span
                    className={cn(
                        'inline-flex items-center gap-1 rounded-sm px-2 py-0.5 text-xs font-semibold',
                        overdue.total > 0
                            ? 'bg-status-batal-surface text-status-batal'
                            : 'bg-status-selesai-surface text-status-selesai',
                    )}
                >
                    <AlarmClock className="size-3.5" />
                    {overdue.total}
                </span>
            }
        >
            {overdue.items.length === 0 ? (
                <p className="py-6 text-center text-sm text-muted-foreground">
                    Tidak ada pekerjaan yang lewat target.
                </p>
            ) : (
                <ul className="divide-y divide-border">
                    {overdue.items.map((job) => (
                        <li key={job.id}>
                            <Link
                                href={procurements.show(job.id)}
                                className="flex items-center justify-between gap-3 py-2.5 hover:text-primary"
                            >
                                <span className="min-w-0">
                                    <span className="block truncate text-sm font-medium">
                                        {job.name}
                                    </span>
                                    <span className="block text-xs text-muted-foreground">
                                        {job.number} · {job.stage}
                                    </span>
                                </span>
                                <span className="inline-flex shrink-0 items-center gap-1 text-xs font-medium text-destructive">
                                    <CalendarClock className="size-3.5" />
                                    {formatDate(job.target)}
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
        </Panel>
    );
}

function ActivityPanel({ activities }: { activities: ActivityRow[] }) {
    return (
        <Panel title="Aktivitas Terakhir">
            {activities.length === 0 ? (
                <p className="py-6 text-center text-sm text-muted-foreground">
                    Belum ada aktivitas.
                </p>
            ) : (
                <ul className="flex flex-col gap-3">
                    {activities.map((activity) => (
                        <li key={activity.id} className="flex gap-3">
                            <History className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                            <div className="min-w-0 text-sm">
                                <p className="leading-snug">
                                    {activity.description}
                                </p>
                                <p className="mt-0.5 text-xs text-muted-foreground">
                                    <Link
                                        href={procurements.show(
                                            activity.procurement.id,
                                        )}
                                        className="font-medium hover:text-primary hover:underline"
                                    >
                                        {activity.procurement.number ??
                                            activity.procurement.name}
                                    </Link>
                                    {activity.user && ` · ${activity.user}`}
                                    {activity.at &&
                                        ` · ${formatDateTime(activity.at)}`}
                                </p>
                            </div>
                        </li>
                    ))}
                </ul>
            )}
        </Panel>
    );
}

function Meter({ value }: { value: number }) {
    return (
        <div className="h-1.5 w-full overflow-hidden rounded-full bg-muted">
            <div
                className="h-full rounded-full bg-primary transition-[width] duration-500"
                style={{ width: `${Math.min(value, 100)}%` }}
            />
        </div>
    );
}

function BudgetSection({
    budget,
    canOpenBudget,
}: {
    budget: ManagerOverviewData['budget'];
    canOpenBudget: boolean;
}) {
    const absorbed = percent(budget.realization, budget.planned);

    return (
        <>
            <div className="grid grid-cols-2 gap-3 lg:grid-cols-5">
                <Figure
                    surface="card"
                    label="Baris PRK"
                    value={
                        <span className="inline-flex items-center gap-1.5">
                            <Hash className="size-4 text-muted-foreground" />
                            {formatNumber(budget.count)}
                        </span>
                    }
                />
                <Figure
                    surface="card"
                    label="Nilai Rencana"
                    value={formatCompactCurrency(budget.planned)}
                />
                <Figure
                    surface="card"
                    label="Nilai PO"
                    value={formatCompactCurrency(budget.po)}
                />
                <Figure
                    surface="card"
                    label={`Realisasi · ${absorbed}%`}
                    value={formatCompactCurrency(budget.realization)}
                    tone="text-status-selesai"
                />
                <Figure
                    surface="card"
                    label="PRK belum diusulkan"
                    value={formatNumber(budget.unproposed)}
                    tone="text-status-berjalan"
                />
            </div>

            <div className="grid gap-5 lg:grid-cols-2">
                <Panel
                    title="Per Jenis Anggaran"
                    action={
                        canOpenBudget ? (
                            <Link
                                href={budgetPlans.index()}
                                className="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                            >
                                Perencanaan Anggaran
                                <ArrowRight className="size-3.5" />
                            </Link>
                        ) : undefined
                    }
                >
                    <BudgetTable
                        rows={budget.byType}
                        nameOf={(row) => row.label ?? '-'}
                    />
                </Panel>
                <Panel title="Per Bidang">
                    <BudgetTable
                        rows={budget.byDivision}
                        nameOf={(row) => row.name ?? '-'}
                        showHpe
                    />
                </Panel>
            </div>
        </>
    );
}

function BudgetTable({
    rows,
    nameOf,
    showHpe = false,
}: {
    rows: BudgetRow[];
    nameOf: (row: BudgetRow) => string;
    showHpe?: boolean;
}) {
    if (rows.length === 0) {
        return (
            <p className="py-6 text-center text-sm text-muted-foreground">
                Belum ada data anggaran.
            </p>
        );
    }

    return (
        <table className="w-full text-sm">
            <thead>
                <tr className="text-left text-xs text-muted-foreground">
                    <th className="pb-2 font-medium" />
                    <th className="pb-2 text-right font-medium">Rencana</th>
                    {showHpe && (
                        <th className="pb-2 text-right font-medium">HPE</th>
                    )}
                    <th className="pb-2 text-right font-medium">Realisasi</th>
                </tr>
            </thead>
            <tbody>
                {rows.map((row) => (
                    <tr
                        key={row.key ?? row.name}
                        className="border-t border-border align-top"
                    >
                        <td className="py-2 pr-3">
                            <p className="font-medium">{nameOf(row)}</p>
                            <p className="text-xs text-muted-foreground">
                                {row.count} PRK
                            </p>
                            <div className="mt-1.5 max-w-48">
                                <Meter
                                    value={percent(
                                        row.realization,
                                        row.planned,
                                    )}
                                />
                            </div>
                        </td>
                        <td className="py-2 text-right tabular-nums">
                            {formatCompactCurrency(row.planned)}
                        </td>
                        {showHpe && (
                            <td className="py-2 text-right tabular-nums">
                                {formatCompactCurrency(row.hpe ?? 0)}
                            </td>
                        )}
                        <td className="py-2 text-right tabular-nums">
                            {formatCompactCurrency(row.realization)}
                            <span className="block text-xs text-muted-foreground">
                                {percent(row.realization, row.planned)}%
                            </span>
                        </td>
                    </tr>
                ))}
            </tbody>
        </table>
    );
}

function DivisionTable({
    divisions,
    onOpen,
}: {
    divisions: Division[];
    onOpen: (id: number) => void;
}) {
    return (
        <Panel
            title="Pengadaan per Bidang"
            description="Klik bidang untuk melihat daftar pekerjaannya"
        >
            {divisions.length === 0 ? (
                <p className="py-6 text-center text-sm text-muted-foreground">
                    Belum ada pengadaan.
                </p>
            ) : (
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[640px] text-sm">
                        <thead>
                            <tr className="text-left text-xs text-muted-foreground">
                                <th className="pb-2 font-medium">Bidang</th>
                                <th className="pb-2 text-right font-medium">
                                    Total
                                </th>
                                <th className="pb-2 text-right font-medium">
                                    Berjalan
                                </th>
                                <th className="pb-2 text-right font-medium">
                                    Selesai
                                </th>
                                <th className="pb-2 pl-4 font-medium">
                                    Progres
                                </th>
                                <th className="pb-2 text-right font-medium">
                                    HPE
                                </th>
                                <th className="pb-2 text-right font-medium">
                                    Kontrak
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {divisions.map((division) => (
                                <tr
                                    key={division.id}
                                    className="cursor-pointer border-t border-border hover:bg-muted/40"
                                    onClick={() => onOpen(division.id)}
                                >
                                    <td className="py-2.5">
                                        <span className="inline-flex items-center gap-2 font-medium">
                                            <Building2 className="size-4 text-muted-foreground" />
                                            {division.name}
                                        </span>
                                    </td>
                                    <td className="py-2.5 text-right font-semibold tabular-nums">
                                        {division.total}
                                    </td>
                                    <td className="py-2.5 text-right tabular-nums">
                                        {division.running}
                                    </td>
                                    <td className="py-2.5 text-right tabular-nums">
                                        {division.completed}
                                    </td>
                                    <td className="py-2.5 pl-4">
                                        <div className="flex items-center gap-2">
                                            <div className="w-24">
                                                <Meter
                                                    value={percent(
                                                        division.completed,
                                                        division.total,
                                                    )}
                                                />
                                            </div>
                                            <span className="text-xs text-muted-foreground tabular-nums">
                                                {percent(
                                                    division.completed,
                                                    division.total,
                                                )}
                                                %
                                            </span>
                                        </div>
                                    </td>
                                    <td className="py-2.5 text-right tabular-nums">
                                        {formatCompactCurrency(division.hpe)}
                                    </td>
                                    <td className="py-2.5 text-right tabular-nums">
                                        {formatCompactCurrency(
                                            division.contract,
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </Panel>
    );
}

ManagerDashboard.layout = {
    breadcrumbs: [{ title: 'Dashboard Manager', href: dashboard() }],
};
