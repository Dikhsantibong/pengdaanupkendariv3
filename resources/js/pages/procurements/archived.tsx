import { Head, Link, router } from '@inertiajs/react';
import {
    ArchiveRestore,
    Ban,
    Eye,
    RotateCcw,
    Search,
    Trash2,
    X,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { confirmAction } from '@/components/confirm-dialog';
import { DataPagination } from '@/components/data-pagination';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { PeriodFilter } from '@/components/period-filter';
import { formatOfferOrHpe } from '@/components/procurement-table';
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
import { formatDateTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import procurements from '@/routes/procurements';
import type {
    FilterOptions,
    Paginated,
    ProcurementFilters,
    ProcurementRow,
} from '@/types';

const ALL = 'all';

type ArchiveTab = 'all' | 'cancelled' | 'deleted';

type ArchiveCounts = {
    all: number;
    cancelled: number;
    deleted: number;
};

export type ArchivedProcurementRow = ProcurementRow & {
    is_deleted: boolean;
    deleted_at: string | null;
    cancelled_at: string | null;
    cancellation_note: string | null;
    can_restore: boolean;
    can_uncancel: boolean;
};

export default function ArchivedProcurements({
    tab,
    counts,
    procurements: page,
    filters,
    options,
}: {
    tab: ArchiveTab;
    counts: ArchiveCounts;
    procurements: Paginated<ArchivedProcurementRow>;
    filters: ProcurementFilters;
    options: FilterOptions;
}) {
    const [search, setSearch] = useState(filters.search ?? '');
    const isFirstRender = useRef(true);

    const visit = (overrides: Record<string, string | number | null>) => {
        const query: Record<string, string> = {};
        const merged: Record<string, string | number | null | undefined> = {
            tab,
            search: filters.search,
            work_director_id: filters.work_director_id,
            year: filters.year,
            month: filters.month,
            ...overrides,
        };

        Object.entries(merged).forEach(([key, value]) => {
            if (key === 'tab' && (value === 'all' || value === null)) {
                return;
            }

            if (value !== null && value !== undefined && value !== '') {
                query[key] = String(value);
            }
        });

        router.get(procurements.archived.index().url, query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    useEffect(() => {
        if (isFirstRender.current) {
            isFirstRender.current = false;

            return;
        }

        const timeout = setTimeout(
            () => visit({ search: search || null }),
            350,
        );

        return () => clearTimeout(timeout);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    const hasFilters =
        Boolean(filters.search) ||
        Boolean(filters.work_director_id) ||
        Boolean(filters.year) ||
        Boolean(filters.month);

    const cards: Array<{
        key: ArchiveTab;
        label: string;
        count: number;
        hint: string;
    }> = [
        {
            key: 'all',
            label: 'Semua',
            count: counts.all,
            hint: 'Total pengadaan dibatalkan dan dihapus',
        },
        {
            key: 'cancelled',
            label: 'Dibatalkan',
            count: counts.cancelled,
            hint: 'Status Batal (masih bisa dicabut pembatalannya)',
        },
        {
            key: 'deleted',
            label: 'Dihapus / Diarsipkan',
            count: counts.deleted,
            hint: 'Dihapus dari daftar aktif (dapat dipulihkan)',
        },
    ];

    return (
        <>
            <Head title="Pengadaan Dibatalkan & Dihapus" />

            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <PageHeader
                    eyebrow="Pengadaan"
                    title="Pengadaan Dibatalkan & Dihapus"
                    description="Daftar pengadaan yang dibatalkan dan yang dihapus (diarsipkan) terpisah dari daftar pengadaan aktif."
                />

                <div className="grid gap-3 sm:grid-cols-3">
                    {cards.map((card) => {
                        const active = tab === card.key;

                        return (
                            <button
                                key={card.key}
                                type="button"
                                aria-pressed={active}
                                onClick={() => visit({ tab: card.key })}
                                className={cn(
                                    'rounded-md border border-border bg-card p-3.5 text-left transition-colors hover:border-primary/50',
                                    active &&
                                        'border-primary ring-1 ring-primary/30',
                                )}
                            >
                                <span className="block text-xs font-medium text-muted-foreground">
                                    {card.label}
                                </span>
                                <span className="tabular mt-0.5 block text-2xl font-semibold">
                                    {card.count}
                                </span>
                                <span className="mt-1 block text-[11px] text-muted-foreground">
                                    {card.hint}
                                </span>
                            </button>
                        );
                    })}
                </div>

                <div className="flex flex-wrap items-end gap-3 rounded-md border border-border bg-card p-3">
                    <div className="w-full space-y-1.5 sm:w-auto sm:min-w-[14rem] sm:flex-[2_3_16rem]">
                        <Label
                            htmlFor="archived-search"
                            className="section-label"
                        >
                            Cari
                        </Label>
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                id="archived-search"
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Nomor, nama pengadaan, PRK, atau mitra"
                                className="pl-9"
                            />
                        </div>
                    </div>

                    <div className="w-full space-y-1.5 sm:w-auto sm:min-w-36 sm:flex-[1_1_auto]">
                        <Label className="section-label">
                            Direksi Pekerjaan
                        </Label>
                        <Select
                            value={
                                filters.work_director_id === null ||
                                filters.work_director_id === undefined
                                    ? ALL
                                    : String(filters.work_director_id)
                            }
                            onValueChange={(value) =>
                                visit({
                                    work_director_id:
                                        value === ALL ? null : Number(value),
                                })
                            }
                        >
                            <SelectTrigger className="w-0 min-w-full">
                                <SelectValue placeholder="Semua" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value={ALL}>Semua</SelectItem>
                                {options.workDirectors.map((option) => (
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

                    <PeriodFilter
                        years={options.years ?? []}
                        year={filters.year}
                        month={filters.month}
                        onChange={(next) => visit(next)}
                    />

                    {hasFilters && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            onClick={() => {
                                setSearch('');
                                router.get(
                                    procurements.archived.index().url,
                                    tab === 'all' ? {} : { tab },
                                    { preserveScroll: true, replace: true },
                                );
                            }}
                        >
                            <X className="size-4" />
                            Reset
                        </Button>
                    )}
                </div>

                {page.data.length === 0 ? (
                    <div className="rounded-md border border-border bg-card">
                        <EmptyState
                            icon={tab === 'cancelled' ? Ban : Trash2}
                            title="Tidak ada data pengadaan"
                            description="Belum ada pengadaan yang dibatalkan atau dihapus yang sesuai filter saat ini."
                        />
                    </div>
                ) : (
                    <div className="overflow-hidden rounded-md border border-border bg-card">
                        <Table>
                            <TableHeader className="bg-muted/60">
                                <TableRow className="hover:bg-transparent">
                                    <TableHead>Nomor &amp; Pengadaan</TableHead>
                                    <TableHead>
                                        Direksi &amp; Unit Tujuan
                                    </TableHead>
                                    <TableHead className="text-right">
                                        Nilai
                                    </TableHead>
                                    <TableHead>Status &amp; Keterangan</TableHead>
                                    <TableHead>Waktu</TableHead>
                                    <TableHead className="text-right">
                                        Aksi
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {page.data.map((row) => (
                                    <TableRow key={row.id}>
                                        <TableCell>
                                            <span className="tabular block text-xs text-muted-foreground">
                                                {row.number}
                                            </span>
                                            {row.is_deleted ? (
                                                <span className="line-clamp-2 font-medium text-foreground">
                                                    {row.name}
                                                </span>
                                            ) : (
                                                <Link
                                                    href={procurements.show(
                                                        row.id,
                                                    )}
                                                    className="line-clamp-2 font-medium text-foreground hover:text-primary hover:underline"
                                                >
                                                    {row.name}
                                                </Link>
                                            )}
                                            {row.partner_name && (
                                                <span className="mt-0.5 block text-xs text-muted-foreground">
                                                    Mitra: {row.partner_name}
                                                </span>
                                            )}
                                        </TableCell>
                                        <TableCell className="text-xs">
                                            <span className="block font-medium text-foreground">
                                                {row.work_director}
                                            </span>
                                            <span className="text-muted-foreground">
                                                {row.target_unit || '—'}
                                            </span>
                                        </TableCell>
                                        <TableCell className="tabular text-right text-xs whitespace-nowrap">
                                            {formatOfferOrHpe(row)}
                                        </TableCell>
                                        <TableCell className="max-w-xs">
                                            <div className="flex flex-wrap items-center gap-1.5">
                                                {row.is_deleted && (
                                                    <span className="inline-flex items-center gap-1 rounded-sm bg-destructive/10 px-2 py-0.5 text-xs font-medium whitespace-nowrap text-destructive">
                                                        Dihapus
                                                    </span>
                                                )}
                                                {row.status.category ===
                                                    'batal' && (
                                                    <StatusBadge
                                                        label={row.status.name}
                                                        category={
                                                            row.status.category
                                                        }
                                                    />
                                                )}
                                            </div>
                                            {row.cancellation_note && (
                                                <p className="mt-1 text-xs text-muted-foreground">
                                                    {row.cancellation_note}
                                                </p>
                                            )}
                                        </TableCell>
                                        <TableCell className="tabular text-xs whitespace-nowrap text-muted-foreground">
                                            {row.is_deleted && row.deleted_at
                                                ? `Dihapus ${formatDateTime(row.deleted_at)}`
                                                : row.cancelled_at
                                                  ? `Dibatalkan ${formatDateTime(row.cancelled_at)}`
                                                  : '—'}
                                        </TableCell>
                                        <TableCell className="text-right whitespace-nowrap">
                                            <div className="inline-flex items-center justify-end gap-1.5">
                                                {!row.is_deleted && (
                                                    <Button
                                                        asChild
                                                        size="sm"
                                                        variant="outline"
                                                    >
                                                        <Link
                                                            href={procurements.show(
                                                                row.id,
                                                            )}
                                                        >
                                                            <Eye className="size-3.5" />
                                                            Detail
                                                        </Link>
                                                    </Button>
                                                )}
                                                {row.can_uncancel && (
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() => {
                                                            void (async () => {
                                                                const confirmed =
                                                                    await confirmAction(
                                                                        {
                                                                            title: 'Cabut Pembatalan Pengadaan',
                                                                            description: `Pengadaan ${row.number} akan dikembalikan ke status aktif dan muncul kembali di daftar pengadaan.`,
                                                                            confirmLabel:
                                                                                'Cabut Pembatalan',
                                                                            variant:
                                                                                'default',
                                                                        },
                                                                    );

                                                                if (
                                                                    !confirmed
                                                                ) {
                                                                    return;
                                                                }

                                                                router.put(
                                                                    procurements.status.update(
                                                                        row.id,
                                                                    ).url,
                                                                    {
                                                                        cancelled: false,
                                                                    },
                                                                    {
                                                                        preserveScroll: true,
                                                                    },
                                                                );
                                                            })();
                                                        }}
                                                    >
                                                        <RotateCcw className="size-3.5" />
                                                        Cabut Pembatalan
                                                    </Button>
                                                )}
                                                {row.can_restore && (
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() => {
                                                            void (async () => {
                                                                const confirmed =
                                                                    await confirmAction(
                                                                        {
                                                                            title: 'Pulihkan Pengadaan',
                                                                            description: `Pengadaan ${row.number} akan dipulihkan kembali ke daftar pengadaan aktif.`,
                                                                            confirmLabel:
                                                                                'Pulihkan',
                                                                            variant:
                                                                                'default',
                                                                        },
                                                                    );

                                                                if (
                                                                    !confirmed
                                                                ) {
                                                                    return;
                                                                }

                                                                router.post(
                                                                    procurements.archived.restore(
                                                                        row.id,
                                                                    ).url,
                                                                    {},
                                                                    {
                                                                        preserveScroll: true,
                                                                    },
                                                                );
                                                            })();
                                                        }}
                                                    >
                                                        <ArchiveRestore className="size-3.5" />
                                                        Pulihkan
                                                    </Button>
                                                )}
                                                {row.is_deleted &&
                                                    !row.can_restore && (
                                                        <span className="text-xs text-muted-foreground">
                                                            —
                                                        </span>
                                                    )}
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                        <DataPagination page={page} />
                    </div>
                )}
            </div>
        </>
    );
}

ArchivedProcurements.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Dibatalkan & Dihapus', href: procurements.archived.index() },
    ],
};
