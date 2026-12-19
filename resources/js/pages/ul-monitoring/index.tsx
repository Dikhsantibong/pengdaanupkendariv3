import { Head, router } from '@inertiajs/react';
import {
    AlertTriangle,
    ChevronDown,
    ClipboardList,
    Download,
    Eye,
    RotateCcw,
    Search,
} from 'lucide-react';
import { useState } from 'react';
import { VIZ } from '@/components/charts/chart-kit';
import { DataPagination } from '@/components/data-pagination';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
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
import type { Paginated } from '@/types';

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

type ContractFile = {
    id: number;
    label: string;
    download_url: string;
};

type ProcurementMonitorRow = {
    id: number;
    number: string;
    name: string;
    contract_format: string | null;
    target_units: string;
    is_contracted: boolean;
    is_completed: boolean;
    contract_start_date: string | null;
    contract_end_date: string | null;
    days_remaining: number | null;
    is_expiring_soon: boolean;
    contract_files: ContractFile[];
};

type SummaryCounts = {
    total: number;
    contracted: number;
    expiring_soon: number;
    expired: number;
};

type Filters = {
    search: string | null;
    target_unit_id: number | null;
    contract_number_format_id: number | null;
    contracted: string | null;
    expiring: string | null;
    ul_group: string | null;
};

export default function UlMonitoringIndex({
    ulGroup,
    scopeLabel,
    warningDays,
    summary,
    procurements,
    filters,
    unitOptions,
    contractFormats = [],
    ulOptions,
}: {
    ulGroup: UlGroupInfo | null;
    scopeLabel: string;
    warningDays: number;
    summary: SummaryCounts;
    procurements: Paginated<ProcurementMonitorRow>;
    filters: Filters;
    unitOptions: Array<{ value: number; label: string }>;
    contractFormats?: Array<{
        value: number;
        label: string;
        description?: string | null;
    }>;
    ulOptions: UlOption[];
}) {
    const [search, setSearch] = useState(filters.search ?? '');

    const visit = (overrides: Record<string, string | number | null>) => {
        const merged = {
            search: filters.search,
            target_unit_id: filters.target_unit_id,
            contract_number_format_id: filters.contract_number_format_id,
            contracted: filters.contracted,
            expiring: filters.expiring,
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

    const statusFilterValue =
        filters.expiring === '1'
            ? 'expiring'
            : filters.contracted === '1'
              ? 'contracted'
              : ALL;

    const cards = [
        {
            key: 'all' as const,
            label: 'Total Pengadaan',
            value: summary.total,
            color: VIZ.blue,
            active: filters.contracted === null && filters.expiring === null,
            onClick: () => visit({ contracted: null, expiring: null }),
        },
        {
            key: 'contracted' as const,
            label: 'Sudah Terkontrak',
            value: summary.contracted,
            color: VIZ.green,
            active: filters.contracted === '1',
            onClick: () =>
                visit({
                    contracted: filters.contracted === '1' ? null : '1',
                    expiring: null,
                }),
        },
        {
            key: 'expiring' as const,
            label: 'Kontrak Akan Berakhir',
            value: summary.expiring_soon,
            color: VIZ.yellow,
            active: filters.expiring === '1',
            onClick: () =>
                visit({
                    expiring: filters.expiring === '1' ? null : '1',
                    contracted: null,
                }),
        },
    ];

    const isFiltered =
        filters.search !== null ||
        filters.target_unit_id !== null ||
        filters.contract_number_format_id !== null ||
        filters.contracted !== null ||
        filters.expiring !== null;

    const pageTitle = ulGroup
        ? `Daftar Pengadaan ${scopeLabel}`
        : 'Daftar Pengadaan Seluruh UL';
    const unitListText = unitOptions.map((option) => option.label).join(', ');

    return (
        <>
            <Head
                title={
                    ulGroup
                        ? `Daftar Pengadaan ${scopeLabel}`
                        : 'Daftar Pengadaan UL'
                }
            />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="SIM-SCM UP Kendari · Daftar Pengadaan UL"
                    title={pageTitle}
                    description={
                        unitOptions.length > 0
                            ? `Unit cakupan: ${unitListText}. Menampilkan status terkontrak, masa kontrak, sisa hari, dan unduhan dokumen kontrak bertanda tangan.`
                            : scopeLabel === 'Belum ada unit ditandai'
                              ? 'Akun ini belum memiliki unit pembangkit yang ditandai. Hubungi Administrator.'
                              : 'Menampilkan status terkontrak, masa kontrak, sisa hari, dan unduhan dokumen kontrak bertanda tangan.'
                    }
                    actions={
                        <span className="inline-flex items-center gap-1.5 rounded-md border border-border bg-secondary/70 px-3 py-1.5 text-xs font-medium text-secondary-foreground">
                            <Eye className="size-3.5 text-primary" />
                            Hanya baca
                        </span>
                    }
                />

                {summary.expiring_soon > 0 && (
                    <div
                        role="alert"
                        className="flex flex-wrap items-center justify-between gap-3 rounded-md border border-l-2 border-border border-l-status-pending bg-card px-4 py-3"
                    >
                        <div className="flex items-start gap-2.5 text-sm">
                            <AlertTriangle className="mt-0.5 size-4 shrink-0 text-status-pending" />
                            <div>
                                <p className="font-medium text-foreground">
                                    {summary.expiring_soon} kontrak akan segera
                                    berakhir dalam {warningDays} hari ke depan
                                    {summary.expired > 0
                                        ? ` (${summary.expired} telah melewati tanggal berakhir)`
                                        : ''}
                                    .
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    Notifikasi pengingat juga dikirim ke ikon
                                    lonceng akun Anda.
                                </p>
                            </div>
                        </div>

                        {filters.expiring !== '1' && (
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                onClick={() =>
                                    visit({ expiring: '1', contracted: null })
                                }
                            >
                                Lihat kontrak akan berakhir
                            </Button>
                        )}
                    </div>
                )}

                <div className="grid max-w-3xl gap-3 sm:grid-cols-3">
                    {cards.map((card) => (
                        <button
                            key={card.key}
                            type="button"
                            onClick={card.onClick}
                            className={cn(
                                'relative flex min-w-0 flex-col overflow-hidden rounded-md border bg-card p-4 pt-[1.1rem] text-left transition-colors hover:border-primary/50',
                                card.active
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
                    ))}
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

                        {unitOptions.length > 1 && (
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

                        {contractFormats.length > 0 && (
                            <div className="w-full space-y-1.5 sm:w-44">
                                <Label className="section-label">
                                    Metode Pengadaan
                                </Label>
                                <Select
                                    value={
                                        filters.contract_number_format_id ===
                                        null
                                            ? ALL
                                            : String(
                                                  filters.contract_number_format_id,
                                              )
                                    }
                                    onValueChange={(value) =>
                                        visit({
                                            contract_number_format_id:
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
                                        {contractFormats.map((option) => (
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

                        <div className="w-full space-y-1.5 sm:w-52">
                            <Label className="section-label">Status</Label>
                            <Select
                                value={statusFilterValue}
                                onValueChange={(value) =>
                                    visit({
                                        contracted:
                                            value === 'contracted' ? '1' : null,
                                        expiring:
                                            value === 'expiring' ? '1' : null,
                                    })
                                }
                            >
                                <SelectTrigger className="w-0 min-w-full">
                                    <SelectValue placeholder="Semua" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value={ALL}>Semua</SelectItem>
                                    <SelectItem value="contracted">
                                        Sudah Terkontrak
                                    </SelectItem>
                                    <SelectItem value="expiring">
                                        Akan Berakhir (≤ {warningDays} Hari)
                                    </SelectItem>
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
                                            target_unit_id: null,
                                            contract_number_format_id: null,
                                            contracted: null,
                                            expiring: null,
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
                                            <TableHead>Mulai Kontrak</TableHead>
                                            <TableHead>
                                                Berakhir Kontrak
                                            </TableHead>
                                            <TableHead>Sisa Hari</TableHead>
                                            <TableHead>Status</TableHead>
                                            <TableHead className="text-right">
                                                Dokumen Kontrak
                                            </TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {procurements.data.map((row) => (
                                            <TableRow key={row.id}>
                                                <TableCell className="max-w-md">
                                                    <p className="truncate font-medium text-foreground">
                                                        {row.name}
                                                    </p>
                                                    <div className="mt-0.5 flex items-center gap-2">
                                                        <span className="tabular truncate text-xs text-muted-foreground">
                                                            {row.number}
                                                        </span>
                                                        {row.contract_format && (
                                                            <span className="inline-flex shrink-0 items-center rounded-sm bg-secondary px-1.5 py-0.5 text-[11px] font-medium text-secondary-foreground">
                                                                {
                                                                    row.contract_format
                                                                }
                                                            </span>
                                                        )}
                                                    </div>
                                                </TableCell>
                                                <TableCell className="text-sm text-muted-foreground">
                                                    {row.target_units}
                                                </TableCell>
                                                <TableCell className="tabular text-xs whitespace-nowrap text-muted-foreground">
                                                    {row.contract_start_date
                                                        ? formatDate(
                                                              row.contract_start_date,
                                                          )
                                                        : '—'}
                                                </TableCell>
                                                <TableCell className="tabular text-xs whitespace-nowrap text-muted-foreground">
                                                    {row.contract_end_date
                                                        ? formatDate(
                                                              row.contract_end_date,
                                                          )
                                                        : '—'}
                                                </TableCell>
                                                <TableCell className="tabular whitespace-nowrap">
                                                    <RemainingDaysBadge
                                                        row={row}
                                                        warningDays={
                                                            warningDays
                                                        }
                                                    />
                                                </TableCell>
                                                <TableCell>
                                                    {row.is_contracted ? (
                                                        <span className="inline-flex items-center rounded-sm bg-status-selesai-surface px-2 py-0.5 text-xs font-medium text-status-selesai">
                                                            Terkontrak
                                                        </span>
                                                    ) : (
                                                        <span className="text-xs text-muted-foreground">
                                                            —
                                                        </span>
                                                    )}
                                                </TableCell>
                                                <TableCell className="text-right whitespace-nowrap">
                                                    {!row.is_contracted ? (
                                                        <span className="text-xs text-muted-foreground">
                                                            —
                                                        </span>
                                                    ) : row.contract_files
                                                          .length === 0 ? (
                                                        <span className="text-xs text-muted-foreground">
                                                            Berkas belum
                                                            tersedia
                                                        </span>
                                                    ) : row.contract_files
                                                          .length === 1 ? (
                                                        <Button
                                                            asChild
                                                            size="sm"
                                                            variant="outline"
                                                        >
                                                            <a
                                                                href={
                                                                    row
                                                                        .contract_files[0]
                                                                        .download_url
                                                                }
                                                            >
                                                                <Download className="size-3.5" />
                                                                Unduh Kontrak
                                                            </a>
                                                        </Button>
                                                    ) : (
                                                        <DropdownMenu>
                                                            <DropdownMenuTrigger
                                                                asChild
                                                            >
                                                                <Button
                                                                    size="sm"
                                                                    variant="outline"
                                                                >
                                                                    <Download className="size-3.5" />
                                                                    Unduh
                                                                    Kontrak (
                                                                    {
                                                                        row
                                                                            .contract_files
                                                                            .length
                                                                    }
                                                                    )
                                                                    <ChevronDown className="size-3.5" />
                                                                </Button>
                                                            </DropdownMenuTrigger>
                                                            <DropdownMenuContent align="end">
                                                                {row.contract_files.map(
                                                                    (file) => (
                                                                        <DropdownMenuItem
                                                                            key={
                                                                                file.id
                                                                            }
                                                                            asChild
                                                                        >
                                                                            <a
                                                                                href={
                                                                                    file.download_url
                                                                                }
                                                                            >
                                                                                <Download className="size-3.5" />
                                                                                {
                                                                                    file.label
                                                                                }
                                                                            </a>
                                                                        </DropdownMenuItem>
                                                                    ),
                                                                )}
                                                            </DropdownMenuContent>
                                                        </DropdownMenu>
                                                    )}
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

function RemainingDaysBadge({
    row,
    warningDays,
}: {
    row: ProcurementMonitorRow;
    warningDays: number;
}) {
    if (!row.is_contracted) {
        return <span className="text-xs text-muted-foreground">—</span>;
    }

    if (row.is_completed) {
        return <span className="text-xs text-muted-foreground">Selesai</span>;
    }

    if (row.days_remaining === null) {
        return <span className="text-xs text-muted-foreground">—</span>;
    }

    if (row.days_remaining < 0) {
        return (
            <span className="inline-flex items-center rounded-sm bg-status-batal-surface px-2 py-0.5 text-xs font-medium text-status-batal">
                Lewat {Math.abs(row.days_remaining)} hari
            </span>
        );
    }

    if (row.days_remaining === 0) {
        return (
            <span className="inline-flex items-center rounded-sm bg-status-batal-surface px-2 py-0.5 text-xs font-medium text-status-batal">
                Berakhir hari ini
            </span>
        );
    }

    if (row.days_remaining <= warningDays) {
        return (
            <span className="inline-flex items-center rounded-sm bg-status-pending-surface px-2 py-0.5 text-xs font-medium text-status-pending">
                Sisa {row.days_remaining} hari
            </span>
        );
    }

    return (
        <span className="text-xs text-foreground">
            Sisa {row.days_remaining} hari
        </span>
    );
}

UlMonitoringIndex.layout = {
    breadcrumbs: [
        { title: 'Daftar Pengadaan UL', href: ulMonitoring.index() },
    ],
};
