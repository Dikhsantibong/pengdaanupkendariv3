import { Head, Link, router } from '@inertiajs/react';
import {
    ChevronRight,
    ClipboardList,
    Eye,
    RotateCcw,
    Search,
} from 'lucide-react';
import { useState } from 'react';
import { VIZ } from '@/components/charts/chart-kit';
import { DataPagination } from '@/components/data-pagination';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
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
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import ulMonitoring from '@/routes/ul-monitoring';
import type { Paginated, StatusCategory } from '@/types';

const ALL = 'all';

type UlGroupInfo = {
    value: string;
    label: string;
    units: string[];
};

type UlOption = {
    value: string;
    label: string;
    units: string[];
};

type ProcurementMonitorRow = {
    id: number;
    number: string;
    name: string;
    target_units: string;
    work_director: string | null;
    stage: string;
    stage_label: string;
    progress_status: {
        name: string;
        category: StatusCategory;
    };
    planner: string | null;
    executor: string | null;
    target_completion_date: string | null;
    checklist_completed: number;
    checklist_total: number;
    checklist_percent: number;
};

type StageCounts = {
    total: number;
    usulan: number;
    perencanaan: number;
    pelaksanaan: number;
    keuangan: number;
    selesai: number;
    batal: number;
};

type Filters = {
    search: string | null;
    stage: string | null;
    target_unit_id: number | null;
    ul_group: string | null;
};

const STAGE_BADGE_CLASSES: Record<string, string> = {
    usulan: 'bg-status-pending-surface text-status-pending',
    perencanaan: 'bg-secondary text-secondary-foreground',
    pelaksanaan: 'bg-primary/10 text-primary',
    keuangan: 'bg-status-berjalan-surface text-status-berjalan',
    selesai: 'bg-status-selesai-surface text-status-selesai',
    batal: 'bg-status-batal-surface text-status-batal',
};

export default function UlMonitoringIndex({
    ulGroup,
    scopeLabel,
    stageCounts,
    procurements,
    filters,
    unitOptions,
    ulOptions,
    stageOptions,
}: {
    ulGroup: UlGroupInfo | null;
    scopeLabel: string;
    stageCounts: StageCounts;
    procurements: Paginated<ProcurementMonitorRow>;
    filters: Filters;
    unitOptions: Array<{ value: number; label: string }>;
    ulOptions: UlOption[];
    stageOptions: Array<{ value: string; label: string }>;
}) {
    const [search, setSearch] = useState(filters.search ?? '');

    const visit = (overrides: Record<string, string | number | null>) => {
        const merged = {
            search: filters.search,
            stage: filters.stage,
            target_unit_id: filters.target_unit_id,
            ul_group: filters.ul_group,
            ...overrides,
        };
        const query: Record<string, string> = {};

        Object.entries(merged).forEach(([key, value]) => {
            if (value === null || value === '') {
                return;
            }

            query[key] = String(value);
        });

        router.get(ulMonitoring.index().url, query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const cards = [
        {
            key: null as string | null,
            label: 'Total Pengadaan',
            value: stageCounts.total,
            color: VIZ.blue,
        },
        {
            key: 'usulan',
            label: 'Usulan',
            value: stageCounts.usulan,
            color: VIZ.grey,
        },
        {
            key: 'perencanaan',
            label: 'Perencanaan',
            value: stageCounts.perencanaan,
            color: VIZ.sky,
        },
        {
            key: 'pelaksanaan',
            label: 'Pelaksanaan',
            value: stageCounts.pelaksanaan,
            color: VIZ.blue,
        },
        {
            key: 'keuangan',
            label: 'Penyerahan & Bayar',
            value: stageCounts.keuangan,
            color: VIZ.navy,
        },
        {
            key: 'selesai',
            label: 'Selesai',
            value: stageCounts.selesai,
            color: VIZ.green,
        },
    ];

    const isFiltered =
        filters.search !== null ||
        filters.stage !== null ||
        filters.target_unit_id !== null;

    const pageTitle = ulGroup ? `Pengadaan ${scopeLabel}` : 'Daftar Pengadaan';
    const unitListText = unitOptions.map((option) => option.label).join(', ');

    return (
        <>
            <Head
                title={
                    ulGroup
                        ? `Daftar Pengadaan ${scopeLabel}`
                        : 'Pantau Pengadaan UL'
                }
            />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="SIM-SCM UP Kendari · Pantau Pengadaan UL"
                    title={pageTitle}
                    description={
                        unitOptions.length > 0
                            ? `Unit cakupan: ${unitListText}. Hanya menampilkan tahap, identitas utama, dan status kelengkapan checklist.`
                            : scopeLabel === 'Belum ada unit ditandai'
                              ? 'Akun ini belum memiliki unit pembangkit yang ditandai. Hubungi Administrator.'
                              : 'Progres tahapan dan status kelengkapan checklist dokumen tanpa akses berkas.'
                    }
                    actions={
                        <span className="inline-flex items-center gap-1.5 rounded-md border border-border bg-secondary/70 px-3 py-1.5 text-xs font-medium text-secondary-foreground">
                            <Eye className="size-3.5 text-primary" />
                            Mode pantau · Hanya baca
                        </span>
                    }
                />

                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-6">
                    {cards.map((card) => {
                        const active =
                            card.key === null
                                ? filters.stage === null
                                : filters.stage === card.key;

                        return (
                            <button
                                key={card.label}
                                type="button"
                                onClick={() =>
                                    visit({
                                        stage:
                                            card.key === null || active
                                                ? null
                                                : card.key,
                                    })
                                }
                                className={cn(
                                    'relative flex min-w-0 flex-col overflow-hidden rounded-md border bg-card p-4 pt-[1.1rem] text-left transition-colors hover:border-primary/50',
                                    active
                                        ? 'border-primary ring-1 ring-primary'
                                        : 'border-border',
                                )}
                            >
                                <span
                                    className="absolute inset-x-0 top-0 h-0.5"
                                    style={{ backgroundColor: card.color }}
                                />
                                <span className="section-label truncate">
                                    {card.label}
                                </span>
                                <span className="tabular mt-1 text-2xl leading-tight font-semibold text-foreground">
                                    {card.value}
                                </span>
                            </button>
                        );
                    })}
                </div>

                <section className="rounded-md border border-border bg-card px-4 py-3">
                    <form
                        className="flex flex-wrap items-end gap-3"
                        onSubmit={(event) => {
                            event.preventDefault();
                            visit({ search: search.trim() || null });
                        }}
                    >
                        <div className="w-full space-y-1.5 sm:w-auto sm:min-w-56 sm:flex-[1_1_auto]">
                            <Label
                                htmlFor="ul-monitor-search"
                                className="section-label"
                            >
                                Cari
                            </Label>
                            <div className="relative">
                                <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                                <Input
                                    id="ul-monitor-search"
                                    value={search}
                                    onChange={(event) =>
                                        setSearch(event.target.value)
                                    }
                                    placeholder="Nomor pengadaan atau nama pekerjaan"
                                    className="pl-8"
                                />
                            </div>
                        </div>

                        {ulOptions.length > 0 && (
                            <div className="w-full space-y-1.5 sm:w-48">
                                <Label className="section-label">
                                    Unit Layanan (UL)
                                </Label>
                                <Select
                                    value={filters.ul_group ?? ALL}
                                    onValueChange={(value) =>
                                        visit({
                                            ul_group:
                                                value === ALL ? null : value,
                                            target_unit_id: null,
                                        })
                                    }
                                >
                                    <SelectTrigger className="w-0 min-w-full">
                                        <SelectValue placeholder="Semua UL" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value={ALL}>
                                            Semua UL
                                        </SelectItem>
                                        {ulOptions.map((option) => (
                                            <SelectItem
                                                key={option.value}
                                                value={option.value}
                                            >
                                                {option.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        )}

                        {unitOptions.length > 0 && (
                            <div className="w-full space-y-1.5 sm:w-48">
                                <Label className="section-label">
                                    Unit Tujuan
                                </Label>
                                <Select
                                    value={
                                        filters.target_unit_id === null
                                            ? ALL
                                            : String(filters.target_unit_id)
                                    }
                                    onValueChange={(value) =>
                                        visit({
                                            target_unit_id:
                                                value === ALL ? null : value,
                                        })
                                    }
                                >
                                    <SelectTrigger className="w-0 min-w-full">
                                        <SelectValue placeholder="Semua" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value={ALL}>
                                            Semua
                                        </SelectItem>
                                        {unitOptions.map((option) => (
                                            <SelectItem
                                                key={option.value}
                                                value={String(option.value)}
                                            >
                                                {option.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        )}

                        <div className="w-full space-y-1.5 sm:w-44">
                            <Label className="section-label">Tahap</Label>
                            <Select
                                value={filters.stage ?? ALL}
                                onValueChange={(value) =>
                                    visit({
                                        stage: value === ALL ? null : value,
                                    })
                                }
                            >
                                <SelectTrigger className="w-0 min-w-full">
                                    <SelectValue placeholder="Semua" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value={ALL}>Semua</SelectItem>
                                    {stageOptions.map((option) => (
                                        <SelectItem
                                            key={option.value}
                                            value={option.value}
                                        >
                                            {option.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="flex items-center gap-2">
                            <Button type="submit" size="sm">
                                Terapkan
                            </Button>
                            {isFiltered && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    onClick={() => {
                                        setSearch('');
                                        visit({
                                            search: null,
                                            stage: null,
                                            target_unit_id: null,
                                        });
                                    }}
                                >
                                    <RotateCcw className="size-3.5" />
                                    Reset
                                </Button>
                            )}
                        </div>
                    </form>
                </section>

                <div className="overflow-hidden rounded-md border border-border bg-card">
                    {procurements.data.length === 0 ? (
                        <EmptyState
                            icon={ClipboardList}
                            title="Belum ada pengadaan"
                            description="Tidak ada data pengadaan pada unit layanan ini yang sesuai filter."
                        />
                    ) : (
                        <>
                            <div className="overflow-x-auto">
                                <Table>
                                    <TableHeader className="bg-muted/60">
                                        <TableRow className="hover:bg-transparent">
                                            <TableHead>Pengadaan</TableHead>
                                            <TableHead>Unit Tujuan</TableHead>
                                            <TableHead>Tahap</TableHead>
                                            <TableHead>
                                                Status Progres
                                            </TableHead>
                                            <TableHead>PIC</TableHead>
                                            <TableHead>
                                                Progres Checklist
                                            </TableHead>
                                            <TableHead className="text-right">
                                                Aksi
                                            </TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {procurements.data.map((row) => (
                                            <TableRow key={row.id}>
                                                <TableCell className="max-w-sm">
                                                    <Link
                                                        href={ulMonitoring.show(
                                                            row.id,
                                                        )}
                                                        className="block truncate font-medium text-foreground hover:text-primary"
                                                    >
                                                        {row.name}
                                                    </Link>
                                                    <p className="tabular truncate text-xs text-muted-foreground">
                                                        {row.number}
                                                        {row.work_director
                                                            ? ` · ${row.work_director}`
                                                            : ''}
                                                    </p>
                                                </TableCell>
                                                <TableCell className="text-xs text-muted-foreground">
                                                    {row.target_units}
                                                </TableCell>
                                                <TableCell>
                                                    <span
                                                        className={cn(
                                                            'inline-flex items-center rounded-sm px-2 py-0.5 text-xs font-medium',
                                                            STAGE_BADGE_CLASSES[
                                                                row.stage
                                                            ] ??
                                                                'bg-muted text-muted-foreground',
                                                        )}
                                                    >
                                                        {row.stage_label}
                                                    </span>
                                                </TableCell>
                                                <TableCell>
                                                    <StatusBadge
                                                        label={
                                                            row.progress_status
                                                                .name
                                                        }
                                                        category={
                                                            row.progress_status
                                                                .category
                                                        }
                                                    />
                                                </TableCell>
                                                <TableCell className="text-xs text-muted-foreground">
                                                    <p>
                                                        Perencana:{' '}
                                                        <span className="text-foreground">
                                                            {row.planner ?? '—'}
                                                        </span>
                                                    </p>
                                                    <p>
                                                        Pelaksana:{' '}
                                                        <span className="text-foreground">
                                                            {row.executor ??
                                                                '—'}
                                                        </span>
                                                    </p>
                                                </TableCell>
                                                <TableCell className="min-w-36">
                                                    <div className="flex items-center justify-between text-xs">
                                                        <span className="tabular font-medium text-foreground">
                                                            {
                                                                row.checklist_percent
                                                            }
                                                            %
                                                        </span>
                                                        <span className="tabular text-muted-foreground">
                                                            {
                                                                row.checklist_completed
                                                            }
                                                            /
                                                            {
                                                                row.checklist_total
                                                            }
                                                        </span>
                                                    </div>
                                                    <div className="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-muted">
                                                        <div
                                                            className="h-full rounded-full bg-primary transition-[width] duration-300"
                                                            style={{
                                                                width: `${row.checklist_percent}%`,
                                                            }}
                                                        />
                                                    </div>
                                                    {row.target_completion_date && (
                                                        <p className="mt-1 text-[11px] text-muted-foreground">
                                                            Target:{' '}
                                                            {formatDate(
                                                                row.target_completion_date,
                                                            )}
                                                        </p>
                                                    )}
                                                </TableCell>
                                                <TableCell className="text-right whitespace-nowrap">
                                                    <Button
                                                        asChild
                                                        size="sm"
                                                        variant="outline"
                                                    >
                                                        <Link
                                                            href={ulMonitoring.show(
                                                                row.id,
                                                            )}
                                                        >
                                                            Detail Progres
                                                            <ChevronRight className="size-3.5" />
                                                        </Link>
                                                    </Button>
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>
                            <DataPagination page={procurements} />
                        </>
                    )}
                </div>
            </div>
        </>
    );
}

UlMonitoringIndex.layout = {
    breadcrumbs: [
        { title: 'Pantau Pengadaan UL', href: ulMonitoring.index() },
    ],
};
