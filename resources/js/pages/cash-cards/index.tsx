import { Head, router, useForm } from '@inertiajs/react';
import {
    ArrowRight,
    CheckCircle2,
    CreditCard,
    Eye,
    FileSpreadsheet,
    ListPlus,
    Pencil,
    Plus,
    RotateCcw,
    Save,
    Search,
    Send,
    Settings2,
    Trash2,
    Undo2,
} from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { confirmAction } from '@/components/confirm-dialog';
import { CurrencyInput } from '@/components/currency-input';
import { DataPagination } from '@/components/data-pagination';
import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { MONTHS } from '@/components/period-filter';
import { ItemListCard } from '@/components/procurement/item-list-card';
import type {
    ItemRowPayload,
    ProcurementItem,
} from '@/components/procurement/item-list-card';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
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
import { Textarea } from '@/components/ui/textarea';
import { formatCurrency, formatDateTime, formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';
import cashCards from '@/routes/cash-cards';
import type { Paginated } from '@/types/procurement';

/** A row of the Rincian Pekerjaan: a group heading or a work item. */
type CashCardItem = {
    id: number;
    kind: 'group' | 'item';
    description: string;
    volume: number | null;
    unit: string | null;
    unit_price: number | null;
};

type CashCard = {
    id: number;
    number: string | null;
    title: string;
    ul_group: string;
    ul_group_label: string;
    location: string;
    period_year: number | null;
    period_month: number | null;
    /** As "Desember 2026"; null for a card raised before periods. */
    period_label: string | null;
    value: number;
    /** Null when the card has a Rincian Pekerjaan. */
    volume: number | null;
    unit_of_measure: string | null;
    items: CashCardItem[];
    state: string;
    state_label: string;
    proposer: string;
    manager: string | null;
    submitted_at: string | null;
    manager_decided_by: string | null;
    manager_decided_at: string | null;
    manager_note: string | null;
    finance_pic: string | null;
    finance_lead: string | null;
    prk_number: string | null;
    prk_description: string | null;
    coa_code: string | null;
    coa_description: string | null;
    finance_submitted_by: string | null;
    finance_submitted_at: string | null;
    finance_return_note: string | null;
    processed_by: string | null;
    processed_at: string | null;
    /** The last hand-back to the pengusul, to be fixed. */
    returned_by: string | null;
    returned_at: string | null;
    returned_from: string | null;
    return_note: string | null;
    created_at: string | null;
    can: {
        update: boolean;
        delete: boolean;
        decide: boolean;
        finance: boolean;
        process: boolean;
        returnToProposer: boolean;
    };
};

type Option = { value: string; label: string };
type PrkOption = Option & { description: string | null };
type CoaOption = Option & {
    description: string | null;
    summary: string;
    workDirector: string | null;
};

type Settings = {
    groups: Array<{ value: string; label: string; units: string[] }>;
    financePics: Record<string, number | null>;
    financeUsers: Array<{ value: number; label: string }>;
};

type PageProps = {
    cards: Paginated<CashCard>;
    filters: {
        search: string | null;
        state: string | null;
        view: string;
        year: number | null;
        month: number | null;
    };
    filterYears: number[];
    counts: { awaiting: number; all: number };
    states: Option[];
    account: { role: string; group: string | null; manager: string | null };
    canCreate: boolean;
    locations: string[];
    periodYears: number[];
    prkOptions: PrkOption[];
    coaOptions: CoaOption[];
    settings: Settings | null;
};

const STATE_TONES: Record<string, string> = {
    draft: 'bg-muted text-muted-foreground',
    menunggu_manager: 'bg-amber-500/10 text-amber-700 dark:text-amber-400',
    dikembalikan: 'bg-destructive/10 text-destructive',
    di_keuangan: 'bg-sky-500/10 text-sky-700 dark:text-sky-400',
    menunggu_tl_keuangan:
        'bg-indigo-500/10 text-indigo-700 dark:text-indigo-400',
    selesai: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400',
};

const FLOW = [
    { key: 'pengusul', label: 'Pengusul UL', note: 'Isi cash card' },
    { key: 'manager', label: 'Manager UL', note: 'Setujui' },
    { key: 'keuangan', label: 'Staf Keuangan', note: 'Isi PRK & COA' },
    { key: 'tl', label: 'TL Keuangan', note: 'Proses selesai' },
];

/** Which step of the flow a card is at. */
function stepOf(state: string): number {
    return (
        {
            draft: 0,
            dikembalikan: 0,
            menunggu_manager: 1,
            di_keuangan: 2,
            menunggu_tl_keuangan: 3,
            selesai: 4,
        }[state] ?? 0
    );
}

/**
 * The Cash Card menu: the pengusul UL raises cards for its UL, the Manager
 * UL approves them, the PIC Keuangan gives them a PRK and a COA, and TL
 * Keuangan processes them.
 */
export default function CashCardIndex(props: PageProps) {
    const {
        cards,
        filters,
        filterYears,
        counts,
        states,
        account,
        canCreate,
        settings,
    } = props;
    const [search, setSearch] = useState(filters.search ?? '');
    const [editing, setEditing] = useState<CashCard | null>(null);
    const [formOpen, setFormOpen] = useState(false);
    const [detailId, setDetailId] = useState<number | null>(null);
    const firstRender = useRef(true);
    const detail = cards.data.find((card) => card.id === detailId) ?? null;

    const visit = (overrides: Record<string, string | null>) => {
        const query = Object.fromEntries(
            Object.entries({
                search: filters.search,
                state: filters.state,
                view: filters.view,
                year: filters.year === null ? null : String(filters.year),
                month: filters.month === null ? null : String(filters.month),
                ...overrides,
            }).filter(
                (entry): entry is [string, string] =>
                    entry[1] !== null && entry[1] !== '',
            ),
        );

        router.get(cashCards.index().url, query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    useEffect(() => {
        if (firstRender.current) {
            firstRender.current = false;

            return;
        }

        // Nothing typed since the page came: no reload.
        if (search === (filters.search ?? '')) {
            return;
        }

        const timer = setTimeout(() => visit({ search }), 350);

        return () => clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    return (
        <>
            <Head title="Cash Card" />

            <div className="flex flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    eyebrow="Cash Card UL"
                    title="Cash Card"
                    description={
                        account.group
                            ? `${account.role} · ${account.group}${account.manager ? ` · Manager: ${account.manager}` : ''}`
                            : account.role
                    }
                    actions={
                        <div className="flex flex-wrap gap-2">
                            {canCreate && (
                                <Button
                                    onClick={() => {
                                        setEditing(null);
                                        setFormOpen(true);
                                    }}
                                >
                                    <Plus className="size-4" />
                                    Ajukan Cash Card
                                </Button>
                            )}
                        </div>
                    }
                />

                <ol className="grid gap-2 sm:grid-cols-4">
                    {FLOW.map((step, index) => (
                        <li
                            key={step.key}
                            className="flex items-center gap-3 rounded-md border border-border bg-card px-3 py-2.5"
                        >
                            <span className="flex size-7 shrink-0 items-center justify-center rounded-full bg-primary text-xs font-bold text-primary-foreground">
                                {index + 1}
                            </span>
                            <span className="min-w-0 leading-tight">
                                <span className="block text-sm font-semibold">
                                    {step.label}
                                </span>
                                <span className="block text-xs text-muted-foreground">
                                    {step.note}
                                </span>
                            </span>
                            {index < FLOW.length - 1 && (
                                <ArrowRight className="ml-auto hidden size-4 text-muted-foreground sm:block" />
                            )}
                        </li>
                    ))}
                </ol>

                {settings && <SettingsPanel settings={settings} />}

                <section className="rounded-md border border-border bg-card">
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border px-4 py-3">
                        <div className="inline-flex rounded-md border border-border p-0.5 text-sm">
                            {[
                                {
                                    value: 'mine',
                                    label: 'Perlu Tindakan',
                                    count: counts.awaiting,
                                },
                                {
                                    value: 'all',
                                    label: 'Semua',
                                    count: counts.all,
                                },
                            ].map((tab) => (
                                <button
                                    key={tab.value}
                                    type="button"
                                    onClick={() =>
                                        visit({ view: tab.value, page: null })
                                    }
                                    className={cn(
                                        'rounded-sm px-3 py-1.5 font-medium transition-colors',
                                        filters.view === tab.value
                                            ? 'bg-primary text-primary-foreground'
                                            : 'text-muted-foreground hover:text-foreground',
                                    )}
                                >
                                    {tab.label}
                                    <span className="ml-1.5 tabular-nums opacity-80">
                                        {tab.count}
                                    </span>
                                </button>
                            ))}
                        </div>
                        <div className="flex flex-wrap items-center gap-2">
                            <div className="relative">
                                <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                                <Input
                                    value={search}
                                    onChange={(event) =>
                                        setSearch(event.target.value)
                                    }
                                    placeholder="Cari judul, nomor, unit"
                                    className="h-9 w-60 pl-8"
                                    aria-label="Cari cash card"
                                />
                            </div>
                            <Select
                                value={filters.state ?? 'all'}
                                onValueChange={(value) =>
                                    visit({
                                        state: value === 'all' ? null : value,
                                        page: null,
                                    })
                                }
                            >
                                <SelectTrigger
                                    className="h-9 w-52"
                                    aria-label="Saring status"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">
                                        Semua status
                                    </SelectItem>
                                    {states.map((state) => (
                                        <SelectItem
                                            key={state.value}
                                            value={state.value}
                                        >
                                            {state.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                    </div>

                    {/* The period, and the Excel of what the list shows. */}
                    <div className="flex flex-wrap items-center gap-2 border-b border-border bg-muted/30 px-4 py-2.5">
                        <span className="text-sm font-medium">Periode</span>
                        <Select
                            value={filters.year ? String(filters.year) : 'all'}
                            onValueChange={(value) =>
                                visit({
                                    year: value === 'all' ? null : value,
                                    page: null,
                                })
                            }
                        >
                            <SelectTrigger
                                className="h-9 w-32 bg-background"
                                aria-label="Saring tahun periode"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">Semua tahun</SelectItem>
                                {filterYears.map((year) => (
                                    <SelectItem key={year} value={String(year)}>
                                        {year}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <Select
                            value={
                                filters.month ? String(filters.month) : 'all'
                            }
                            onValueChange={(value) =>
                                visit({
                                    month: value === 'all' ? null : value,
                                    page: null,
                                })
                            }
                        >
                            <SelectTrigger
                                className="h-9 w-36 bg-background"
                                aria-label="Saring bulan periode"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">Semua bulan</SelectItem>
                                {MONTHS.map((month, index) => (
                                    <SelectItem
                                        key={month}
                                        value={String(index + 1)}
                                    >
                                        {month}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        {/* Every page of the cards on screen: tab, search,
                            status and period. */}
                        <Button
                            asChild
                            className="ml-auto bg-emerald-600 text-white hover:bg-emerald-700"
                        >
                            <a
                                href={cashCards.export.url({
                                    query: {
                                        view: filters.view,
                                        ...(filters.search
                                            ? { search: filters.search }
                                            : {}),
                                        ...(filters.state
                                            ? { state: filters.state }
                                            : {}),
                                        ...(filters.year
                                            ? { year: filters.year }
                                            : {}),
                                        ...(filters.month
                                            ? { month: filters.month }
                                            : {}),
                                    },
                                })}
                            >
                                <FileSpreadsheet className="size-4" />
                                Ekspor Excel
                                {filters.year || filters.month
                                    ? ` · ${[filters.month ? MONTHS[filters.month - 1] : null, filters.year].filter(Boolean).join(' ')}`
                                    : ''}
                            </a>
                        </Button>
                    </div>

                    {cards.data.length === 0 ? (
                        <EmptyState
                            icon={CreditCard}
                            title={
                                filters.view === 'mine'
                                    ? 'Tidak ada cash card yang menunggu Anda'
                                    : 'Belum ada cash card'
                            }
                            className="py-12"
                        />
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[860px] text-sm">
                                <thead className="bg-muted/40 text-left text-xs text-muted-foreground">
                                    <tr>
                                        <th className="px-4 py-2.5 font-medium">
                                            Nomor
                                        </th>
                                        <th className="px-4 py-2.5 font-medium">
                                            Judul Pekerjaan
                                        </th>
                                        <th className="px-4 py-2.5 font-medium">
                                            Unit / Central
                                        </th>
                                        <th className="px-4 py-2.5 text-right font-medium">
                                            Nilai
                                        </th>
                                        <th className="px-4 py-2.5 text-right font-medium">
                                            Volume / Rincian
                                        </th>
                                        <th className="px-4 py-2.5 font-medium">
                                            Status
                                        </th>
                                        <th className="px-4 py-2.5" />
                                    </tr>
                                </thead>
                                <tbody>
                                    {cards.data.map((card) => (
                                        <tr
                                            key={card.id}
                                            className="border-t border-border hover:bg-muted/30"
                                        >
                                            <td className="px-4 py-3 font-mono text-xs whitespace-nowrap">
                                                {card.number ?? 'Draft'}
                                            </td>
                                            <td className="px-4 py-3">
                                                <p className="font-medium">
                                                    {card.title}
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    {card.proposer}
                                                    {card.period_label &&
                                                        ` · Periode ${card.period_label}`}
                                                </p>
                                            </td>
                                            <td className="px-4 py-3">
                                                <p>{card.location}</p>
                                                <p className="text-xs text-muted-foreground">
                                                    {card.ul_group_label}
                                                </p>
                                            </td>
                                            <td className="px-4 py-3 text-right whitespace-nowrap tabular-nums">
                                                {formatCurrency(card.value)}
                                            </td>
                                            <td className="px-4 py-3 text-right whitespace-nowrap tabular-nums">
                                                {card.items.length > 0
                                                    ? `${card.items.length} item`
                                                    : `${formatNumber(card.volume ?? 0)} ${card.unit_of_measure ?? ''}`}
                                            </td>
                                            <td className="px-4 py-3">
                                                <StateBadge card={card} />
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                <Button
                                                    size="sm"
                                                    variant={
                                                        Object.values(
                                                            card.can,
                                                        ).some(Boolean)
                                                            ? 'default'
                                                            : 'outline'
                                                    }
                                                    onClick={() =>
                                                        setDetailId(card.id)
                                                    }
                                                >
                                                    <Eye className="size-3.5" />
                                                    {Object.values(
                                                        card.can,
                                                    ).some(Boolean)
                                                        ? 'Buka'
                                                        : 'Detail'}
                                                </Button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                    <DataPagination page={cards} />
                </section>
            </div>

            <CardFormDialog
                open={formOpen}
                onOpenChange={setFormOpen}
                card={editing}
                locations={props.locations}
                periodYears={props.periodYears}
            />

            <DetailDialog
                card={detail}
                onClose={() => setDetailId(null)}
                onEdit={(card) => {
                    setDetailId(null);
                    setEditing(card);
                    setFormOpen(true);
                }}
                prkOptions={props.prkOptions}
                coaOptions={props.coaOptions}
            />
        </>
    );
}

function StateBadge({ card }: { card: CashCard }) {
    return (
        <span
            className={cn(
                'inline-flex w-fit items-center gap-1.5 rounded-sm px-2 py-0.5 text-xs font-medium whitespace-nowrap',
                STATE_TONES[card.state],
            )}
        >
            <span className="size-1.5 rounded-full bg-current" />
            {card.state_label}
        </span>
    );
}

/** The administrator picks the PIC Keuangan of each UL. */
function SettingsPanel({ settings }: { settings: Settings }) {
    const form = useForm<{ pics: Record<string, string> }>({
        pics: Object.fromEntries(
            settings.groups.map((group) => [
                group.value,
                settings.financePics[group.value] === null ||
                settings.financePics[group.value] === undefined
                    ? 'none'
                    : String(settings.financePics[group.value]),
            ]),
        ),
    });

    return (
        <section className="rounded-md border border-border bg-card">
            <header className="flex items-center gap-2 border-b border-border px-4 py-3">
                <Settings2 className="size-4 text-muted-foreground" />
                <h2 className="text-sm font-semibold">
                    PIC Keuangan per UL (Super Admin)
                </h2>
            </header>
            <form
                className="grid gap-4 p-4 md:grid-cols-2 xl:grid-cols-4"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.transform((data) => ({
                        pics: Object.fromEntries(
                            Object.entries(data.pics).map(([group, pic]) => [
                                group,
                                pic === 'none' ? null : Number(pic),
                            ]),
                        ),
                    }));
                    form.put(cashCards.settings().url, {
                        preserveScroll: true,
                    });
                }}
            >
                {settings.groups.map((group) => (
                    <div key={group.value} className="grid gap-1.5">
                        <Label htmlFor={`pic-${group.value}`}>
                            {group.label}
                        </Label>
                        <Select
                            value={form.data.pics[group.value]}
                            onValueChange={(value) =>
                                form.setData('pics', {
                                    ...form.data.pics,
                                    [group.value]: value,
                                })
                            }
                        >
                            <SelectTrigger
                                id={`pic-${group.value}`}
                                className="w-full"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="none">
                                    Belum ditentukan
                                </SelectItem>
                                {settings.financeUsers.map((user) => (
                                    <SelectItem
                                        key={user.value}
                                        value={String(user.value)}
                                    >
                                        {user.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <p className="text-xs text-muted-foreground">
                            {group.units.join(', ')}
                        </p>
                        <InputError
                            message={
                                (form.errors as Record<string, string>)[
                                    `pics.${group.value}`
                                ]
                            }
                        />
                    </div>
                ))}
                <div className="md:col-span-2 xl:col-span-4">
                    <Button type="submit" size="sm" disabled={form.processing}>
                        <Save className="size-3.5" />
                        Simpan PIC Keuangan
                    </Button>
                </div>
            </form>
        </section>
    );
}

type CardFormValues = {
    title: string;
    location: string;
    period_year: string;
    period_month: string;
    /** Typed only for a card without a Rincian Pekerjaan. */
    value: number;
    volume: string;
    unit_of_measure: string;
    item_rows: ItemRowPayload[];
    submit: boolean;
};

/** The grid takes its rows as a draft; it keeps no saved items of its own. */
const NO_SAVED_ITEMS: ProcurementItem[] = [];

/** A Rincian opened by hand: one empty row, ready to type in. */
const BLANK_ROWS: ItemRowPayload[] = [
    {
        id: null,
        kind: 'item',
        description: '',
        part_number: null,
        volume: 1,
        unit: null,
        price_before: null,
        unit_price: null,
        previous_po_number: null,
        previous_po_date: null,
        previous_supplier: null,
        previous_price: null,
        quotes: {},
    },
];

/** A card's Rincian Pekerjaan as the item grid takes it. */
function rowsOf(items: CashCardItem[]): ItemRowPayload[] {
    return items.map((item) => ({
        id: item.id,
        kind: item.kind,
        description: item.description,
        part_number: null,
        volume: item.volume,
        unit: item.unit,
        price_before: null,
        unit_price: item.unit_price,
        previous_po_number: null,
        previous_po_date: null,
        previous_supplier: null,
        previous_price: null,
        quotes: {},
    }));
}

/** The card's value: each work item's volume times its unit price. */
function totalOf(rows: ItemRowPayload[]): number {
    return rows.reduce(
        (sum, row) =>
            row.kind === 'item'
                ? sum + (row.volume ?? 0) * (row.unit_price ?? 0)
                : sum,
        0,
    );
}

/** The pengusul UL writes or corrects a cash card. */
function CardFormDialog({
    open,
    onOpenChange,
    card,
    locations,
    periodYears,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    card: CashCard | null;
    locations: string[];
    periodYears: number[];
}) {
    const form = useForm<CardFormValues>({
        title: '',
        location: '',
        period_year: '',
        period_month: '',
        value: 0,
        volume: '',
        unit_of_measure: '',
        item_rows: [],
        submit: false,
    });
    // The grid is drawn afresh, from the card's rows, each time it opens.
    const initialRows = useMemo(() => rowsOf(card?.items ?? []), [card]);
    // With a Rincian Pekerjaan the value is its total, and the card has no
    // volume or unit of its own.
    const hasItems = form.data.item_rows.length > 0;

    // The Rincian is shown only when needed: open for a card that has one,
    // otherwise behind the Tambah Rincian Pekerjaan button.
    const formKey = `${open}-${card?.id ?? 'new'}`;
    const cardHasItems = (card?.items.length ?? 0) > 0;
    const [rincianFor, setRincianFor] = useState(formKey);
    const [showItems, setShowItems] = useState(cardHasItems);
    // Opened by hand, the grid starts with one empty row instead of the
    // card's saved rows.
    const [startBlank, setStartBlank] = useState(false);

    if (rincianFor !== formKey) {
        setRincianFor(formKey);
        setShowItems(cardHasItems);
        setStartBlank(false);
    }

    const openItems = () => {
        setStartBlank(true);
        setShowItems(true);
    };
    const dropItems = () => {
        setShowItems(false);
        form.setData('item_rows', []);
    };

    useEffect(() => {
        if (!open) {
            return;
        }

        form.clearErrors();
        form.setData({
            title: card?.title ?? '',
            location: card?.location ?? '',
            // A new card starts at this month.
            period_year: String(
                card ? (card.period_year ?? '') : new Date().getFullYear(),
            ),
            period_month: String(
                card ? (card.period_month ?? '') : new Date().getMonth() + 1,
            ),
            value: card?.value ?? 0,
            volume: card?.volume == null ? '' : String(card.volume),
            unit_of_measure: card?.unit_of_measure ?? '',
            item_rows: rowsOf(card?.items ?? []),
            submit: false,
        });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, card]);

    const save = (submit: boolean) => {
        form.transform((data) => ({ ...data, submit }));
        const options = {
            preserveScroll: true,
            onSuccess: () => onOpenChange(false),
        };

        if (card) {
            form.put(cashCards.update(card.id).url, options);
        } else {
            form.post(cashCards.store().url, options);
        }
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[92vh] overflow-y-auto sm:max-w-5xl">
                <DialogHeader>
                    <DialogTitle>
                        {card ? 'Ubah Cash Card' : 'Ajukan Cash Card'}
                    </DialogTitle>
                    <DialogDescription>
                        Diajukan ke Manager UL untuk disetujui.
                    </DialogDescription>
                </DialogHeader>

                {card?.state === 'dikembalikan' && card.return_note && (
                    <ReturnNotice card={card} />
                )}

                <div className="grid gap-4">
                    <div className="grid gap-1.5">
                        <Label htmlFor="cc-title">Judul Pekerjaan</Label>
                        <Input
                            id="cc-title"
                            value={form.data.title}
                            onChange={(event) =>
                                form.setData('title', event.target.value)
                            }
                        />
                        <InputError message={form.errors.title} />
                    </div>
                    <div className="grid gap-1.5">
                        <Label htmlFor="cc-location">Unit / Central</Label>
                        <Select
                            value={form.data.location}
                            onValueChange={(value) =>
                                form.setData('location', value)
                            }
                        >
                            <SelectTrigger id="cc-location" className="w-full">
                                <SelectValue placeholder="Pilih unit atau central" />
                            </SelectTrigger>
                            <SelectContent>
                                {locations.map((location) => (
                                    <SelectItem key={location} value={location}>
                                        {location}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <InputError message={form.errors.location} />
                    </div>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-1.5">
                            <Label htmlFor="cc-period-year">
                                Periode — Tahun
                            </Label>
                            <Select
                                value={form.data.period_year}
                                onValueChange={(value) =>
                                    form.setData('period_year', value)
                                }
                            >
                                <SelectTrigger
                                    id="cc-period-year"
                                    className="w-full"
                                >
                                    <SelectValue placeholder="Pilih tahun" />
                                </SelectTrigger>
                                <SelectContent>
                                    {Array.from(
                                        new Set([
                                            ...periodYears,
                                            ...(card?.period_year
                                                ? [card.period_year]
                                                : []),
                                        ]),
                                    )
                                        .sort()
                                        .map((year) => (
                                            <SelectItem
                                                key={year}
                                                value={String(year)}
                                            >
                                                {year}
                                            </SelectItem>
                                        ))}
                                </SelectContent>
                            </Select>
                            <InputError message={form.errors.period_year} />
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="cc-period-month">
                                Periode — Bulan
                            </Label>
                            <Select
                                value={form.data.period_month}
                                onValueChange={(value) =>
                                    form.setData('period_month', value)
                                }
                            >
                                <SelectTrigger
                                    id="cc-period-month"
                                    className="w-full"
                                >
                                    <SelectValue placeholder="Pilih bulan" />
                                </SelectTrigger>
                                <SelectContent>
                                    {MONTHS.map((month, index) => (
                                        <SelectItem
                                            key={month}
                                            value={String(index + 1)}
                                        >
                                            {month}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={form.errors.period_month} />
                        </div>
                    </div>
                    {!hasItems && (
                        <div className="grid gap-4 sm:grid-cols-3">
                            <div className="grid gap-1.5">
                                <Label htmlFor="cc-value">Nilai</Label>
                                <CurrencyInput
                                    id="cc-value"
                                    value={form.data.value}
                                    onValueChange={(value) =>
                                        form.setData('value', value)
                                    }
                                />
                                <InputError message={form.errors.value} />
                            </div>
                            <div className="grid gap-1.5">
                                <Label htmlFor="cc-volume">Volume</Label>
                                <Input
                                    id="cc-volume"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    className="tabular-nums"
                                    value={form.data.volume}
                                    onChange={(event) =>
                                        form.setData(
                                            'volume',
                                            event.target.value,
                                        )
                                    }
                                />
                                <InputError message={form.errors.volume} />
                            </div>
                            <div className="grid gap-1.5">
                                <Label htmlFor="cc-unit">Satuan</Label>
                                <Input
                                    id="cc-unit"
                                    placeholder="Contoh: Ls, Unit, Liter"
                                    value={form.data.unit_of_measure}
                                    onChange={(event) =>
                                        form.setData(
                                            'unit_of_measure',
                                            event.target.value,
                                        )
                                    }
                                />
                                <InputError
                                    message={form.errors.unit_of_measure}
                                />
                            </div>
                        </div>
                    )}
                    {!showItems ? (
                        <button
                            type="button"
                            onClick={openItems}
                            className="flex items-center justify-center gap-2 rounded-md border border-dashed border-border px-3 py-2.5 text-sm font-medium text-primary transition-colors hover:border-primary/50 hover:bg-primary/5"
                        >
                            <ListPlus className="size-4" />
                            Tambah Rincian Pekerjaan
                            <span className="font-normal text-muted-foreground">
                                (jika pekerjaan memiliki rincian)
                            </span>
                        </button>
                    ) : (
                        <div className="grid gap-1.5">
                            <div className="flex flex-wrap items-end justify-between gap-2">
                                <div>
                                    <Label>Rincian Pekerjaan</Label>
                                    <p className="text-xs text-muted-foreground">
                                        {hasItems
                                            ? 'Nilai cash card dihitung dari total rincian; volume dan satuan diambil dari tiap item.'
                                            : 'Isi uraian pekerjaan pada tabel. Selama rincian kosong, Nilai, Volume, dan Satuan di atas yang dipakai.'}
                                    </p>
                                </div>
                                {hasItems && (
                                    <div className="text-right">
                                        <p className="text-xs text-muted-foreground">
                                            Nilai Cash Card
                                        </p>
                                        <p className="tabular text-base font-semibold">
                                            {formatCurrency(
                                                totalOf(form.data.item_rows),
                                            )}
                                        </p>
                                    </div>
                                )}
                            </div>
                            <ItemListCard
                                key={`${formKey}-${startBlank}`}
                                items={NO_SAVED_ITEMS}
                                draft={startBlank ? BLANK_ROWS : initialRows}
                                layout="spk"
                                editable
                                descriptionLabel="Uraian Pekerjaan"
                                allowGroups={false}
                                errors={form.errors as Record<string, string>}
                                onRowsChange={(rows) =>
                                    form.setData('item_rows', rows)
                                }
                            />
                            <InputError message={form.errors.item_rows} />
                            <button
                                type="button"
                                onClick={dropItems}
                                className="justify-self-start text-xs font-medium text-muted-foreground underline-offset-2 hover:text-destructive hover:underline"
                            >
                                Tanpa rincian (hapus tabel rincian)
                            </button>
                        </div>
                    )}
                </div>

                <DialogFooter className="gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        disabled={form.processing}
                        onClick={() => save(false)}
                    >
                        <Save className="size-4" />
                        Simpan Draft
                    </Button>
                    <Button
                        type="button"
                        disabled={form.processing}
                        onClick={() => save(true)}
                    >
                        <Send className="size-4" />
                        Ajukan ke Manager UL
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

function Field({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="min-w-0">
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className="mt-0.5 text-sm font-medium break-words">
                {children}
            </dd>
        </div>
    );
}

/** One card, its history, and whatever the user may do on it. */
function DetailDialog({
    card,
    onClose,
    onEdit,
    prkOptions,
    coaOptions,
}: {
    card: CashCard | null;
    onClose: () => void;
    onEdit: (card: CashCard) => void;
    prkOptions: PrkOption[];
    coaOptions: CoaOption[];
}) {
    const step = card ? stepOf(card.state) : 0;
    const remove = async (target: CashCard) => {
        const confirmed = await confirmAction({
            title: 'Hapus cash card?',
            description: `"${target.title}" akan dihapus permanen.`,
            confirmLabel: 'Hapus',
            variant: 'destructive',
        });

        if (confirmed) {
            router.delete(cashCards.destroy(target.id).url, {
                preserveScroll: true,
                onSuccess: onClose,
            });
        }
    };

    const hasAction = card
        ? card.can.decide ||
          card.can.finance ||
          card.can.process ||
          card.can.returnToProposer
        : false;

    return (
        <Dialog
            open={card !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            {/* Wide and in two columns, so a decision is made without
                scrolling: the card on the left, the action on the right. */}
            <DialogContent className="flex max-h-[94vh] w-[calc(100vw-2rem)] flex-col gap-0 overflow-hidden p-0 sm:max-w-6xl">
                {card && (
                    <>
                        <DialogHeader className="gap-2 border-b border-border px-5 py-3 pr-12">
                            <div className="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
                                <div className="min-w-0">
                                    <DialogTitle className="leading-snug">
                                        {card.title}
                                    </DialogTitle>
                                    <DialogDescription className="mt-1 flex flex-wrap items-center gap-2">
                                        <span className="font-mono">
                                            {card.number ?? 'Draft'}
                                        </span>
                                        <StateBadge card={card} />
                                    </DialogDescription>
                                </div>
                                <ol className="flex flex-wrap gap-1">
                                    {FLOW.map((flow, index) => (
                                        <li
                                            key={flow.key}
                                            className={cn(
                                                'rounded-sm px-2 py-1 text-[11px] font-medium whitespace-nowrap',
                                                index < step ||
                                                    card.state === 'selesai'
                                                    ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400'
                                                    : index === step
                                                      ? 'bg-primary text-primary-foreground'
                                                      : 'bg-muted text-muted-foreground',
                                            )}
                                        >
                                            {index + 1}. {flow.label}
                                        </li>
                                    ))}
                                </ol>
                            </div>
                        </DialogHeader>

                        <div
                            className={cn(
                                'grid min-h-0 flex-1 gap-4 overflow-y-auto px-5 py-4',
                                hasAction &&
                                    'lg:grid-cols-[minmax(0,1fr)_minmax(0,22rem)]',
                            )}
                        >
                            <div className="flex min-w-0 flex-col gap-3">
                                {card.state === 'dikembalikan' &&
                                    card.return_note && (
                                        <ReturnNotice card={card} />
                                    )}
                                <dl className="grid grid-cols-2 gap-x-4 gap-y-2.5 rounded-md border border-border p-3 sm:grid-cols-4">
                                    <Field label="Nilai">
                                        <span className="text-base font-semibold">
                                            {formatCurrency(card.value)}
                                        </span>
                                    </Field>
                                    <Field label="Periode">
                                        {card.period_label ?? '—'}
                                    </Field>
                                    <Field label="Unit / Central">
                                        {card.location}
                                    </Field>
                                    <Field label="UL">
                                        {card.ul_group_label}
                                    </Field>
                                    <Field label="Volume">
                                        {card.items.length > 0
                                            ? `${card.items.length} item rincian`
                                            : `${formatNumber(card.volume ?? 0)} ${card.unit_of_measure ?? ''}`}
                                    </Field>
                                    <Field label="Pengusul">
                                        {card.proposer}
                                    </Field>
                                    <Field label="Diajukan">
                                        {card.submitted_at
                                            ? formatDateTime(card.submitted_at)
                                            : '—'}
                                    </Field>
                                    <Field label="Manager UL">
                                        {card.manager ?? '—'}
                                    </Field>
                                    <Field label="PIC Keuangan">
                                        {card.finance_pic ?? '—'}
                                    </Field>
                                    <Field label="TL Keuangan">
                                        {card.finance_lead ?? '—'}
                                    </Field>
                                    {card.prk_number && (
                                        <Field label="Nomor PRK">
                                            {card.prk_number}
                                            {card.prk_description && (
                                                <span className="block text-xs font-normal text-muted-foreground">
                                                    {card.prk_description}
                                                </span>
                                            )}
                                        </Field>
                                    )}
                                    {card.coa_code && (
                                        <Field label="Nomor COA">
                                            <span className="font-mono">
                                                {card.coa_code}
                                            </span>
                                            {card.coa_description && (
                                                <span className="block text-xs font-normal text-muted-foreground">
                                                    {card.coa_description}
                                                </span>
                                            )}
                                        </Field>
                                    )}
                                </dl>

                                {card.items.length > 0 && (
                                    <RincianTable items={card.items} />
                                )}

                                {!hasAction && <History card={card} />}
                            </div>

                            {hasAction && (
                                <div className="flex min-w-0 flex-col gap-3">
                                    {card.can.decide && (
                                        <ManagerDecision
                                            card={card}
                                            onDone={onClose}
                                        />
                                    )}
                                    {card.can.finance && (
                                        <FinanceForm
                                            card={card}
                                            prkOptions={prkOptions}
                                            coaOptions={coaOptions}
                                            onDone={onClose}
                                        />
                                    )}
                                    {card.can.process && (
                                        <LeadDecision
                                            card={card}
                                            onDone={onClose}
                                        />
                                    )}
                                    {/* The Manager UL's own panel already
                                        returns it while it waits on them. */}
                                    {card.can.returnToProposer &&
                                        !card.can.decide && (
                                            <ReturnToProposer
                                                card={card}
                                                onDone={onClose}
                                            />
                                        )}
                                    <History card={card} />
                                </div>
                            )}
                        </div>

                        {(card.can.update || card.can.delete) && (
                            <DialogFooter className="gap-2 border-t border-border px-5 py-3">
                                {card.can.delete && (
                                    <Button
                                        variant="outline"
                                        onClick={() => remove(card)}
                                    >
                                        <Trash2 className="size-4" />
                                        Hapus
                                    </Button>
                                )}
                                {card.can.update && (
                                    <Button onClick={() => onEdit(card)}>
                                        <Pencil className="size-4" />
                                        Ubah / Ajukan
                                    </Button>
                                )}
                            </DialogFooter>
                        )}
                    </>
                )}
            </DialogContent>
        </Dialog>
    );
}

/**
 * The Rincian Pekerjaan, read only, as the editor's item table: fitted to
 * its column, so it never scrolls sideways; a long one scrolls inside.
 */
function RincianTable({ items }: { items: CashCardItem[] }) {
    const rows = items.filter((item) => item.kind === 'item');
    const amount = (item: CashCardItem) =>
        (item.volume ?? 0) * (item.unit_price ?? 0);

    return (
        <div className="overflow-hidden rounded-md border border-border">
            <p className="border-b border-border bg-muted/40 px-3 py-1.5 text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                Rincian Pekerjaan
            </p>
            <div className="max-h-[calc(94vh-21rem)] overflow-y-auto">
                <table className="w-full table-fixed border-collapse text-xs [&_td]:border-b [&_td]:border-border [&_th]:border-b [&_th]:border-border">
                    <thead className="sticky top-0 bg-muted text-[11px] font-semibold text-foreground/80 uppercase">
                        <tr>
                            <th className="w-9 px-2 py-1.5 text-center">No</th>
                            <th className="px-2 py-1.5 text-left">
                                Uraian Pekerjaan
                            </th>
                            <th className="w-16 px-2 py-1.5 text-right">
                                Volume
                            </th>
                            <th className="w-16 px-2 py-1.5 text-left">
                                Satuan
                            </th>
                            <th className="w-28 px-2 py-1.5 text-right">
                                Harga Satuan
                            </th>
                            <th className="w-28 px-2 py-1.5 text-right">
                                Jumlah
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {rows.map((item, index) => (
                            <tr key={item.id}>
                                <td className="px-2 py-1.5 text-center text-muted-foreground">
                                    {index + 1}
                                </td>
                                <td className="px-2 py-1.5 break-words whitespace-pre-line">
                                    {item.description}
                                </td>
                                <td className="px-2 py-1.5 text-right tabular-nums">
                                    {formatNumber(item.volume ?? 0)}
                                </td>
                                <td className="truncate px-2 py-1.5">
                                    {item.unit}
                                </td>
                                <td className="px-2 py-1.5 text-right tabular-nums">
                                    {formatNumber(item.unit_price ?? 0)}
                                </td>
                                <td className="px-2 py-1.5 text-right font-medium tabular-nums">
                                    {formatNumber(amount(item))}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                    <tfoot className="sticky bottom-0 bg-muted font-semibold">
                        <tr>
                            <td colSpan={5} className="px-2 py-1.5 text-right">
                                Total ({rows.length} item)
                            </td>
                            <td className="px-2 py-1.5 text-right tabular-nums">
                                {formatNumber(
                                    rows.reduce(
                                        (sum, item) => sum + amount(item),
                                        0,
                                    ),
                                )}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    );
}

function History({ card }: { card: CashCard }) {
    const rows = [
        card.submitted_at && {
            at: card.submitted_at,
            text: `Diajukan ${card.proposer} ke ${card.manager ?? 'Manager UL'}`,
        },
        card.manager_decided_at && {
            at: card.manager_decided_at,
            text: `Disetujui ${card.manager_decided_by ?? 'Manager UL'}${card.manager_note ? `: ${card.manager_note}` : ''}`,
        },
        card.returned_at && {
            at: card.returned_at,
            text: `Dikembalikan ke pengusul untuk diperbaiki oleh ${card.returned_by ?? '—'}${card.returned_from ? ` (${card.returned_from})` : ''}: ${card.return_note ?? ''}`,
            warn: true,
        },
        card.finance_submitted_at && {
            at: card.finance_submitted_at,
            text: `PRK & COA diisi ${card.finance_submitted_by ?? 'Keuangan'}, diajukan ke TL Keuangan`,
        },
        card.finance_return_note && {
            at: null,
            text: `Dikembalikan TL Keuangan: ${card.finance_return_note}`,
            warn: true,
        },
        card.processed_at && {
            at: card.processed_at,
            text: `Selesai diproses ${card.processed_by ?? 'TL Keuangan'}`,
        },
    ].filter(Boolean) as Array<{
        at: string | null;
        text: string;
        warn?: boolean;
    }>;

    // In the order they happened; a note without a date stays last.
    rows.sort((a, b) =>
        a.at === null ? 1 : b.at === null ? -1 : a.at.localeCompare(b.at),
    );

    if (rows.length === 0) {
        return null;
    }

    return (
        <ul className="space-y-1.5 text-xs">
            <li className="text-[11px] font-semibold tracking-wide text-muted-foreground uppercase">
                Riwayat
            </li>
            {rows.map((row, index) => (
                <li
                    key={index}
                    className={cn(
                        'flex gap-2 rounded-sm px-2 py-1.5',
                        row.warn
                            ? 'bg-destructive/5 text-destructive'
                            : 'bg-muted/40',
                    )}
                >
                    <CheckCircle2 className="mt-0.5 size-3.5 shrink-0" />
                    <span className="min-w-0">
                        {row.text}
                        {row.at && (
                            <span className="ml-1 text-xs text-muted-foreground">
                                · {formatDateTime(row.at)}
                            </span>
                        )}
                    </span>
                </li>
            ))}
        </ul>
    );
}

/** Why the card came back to its pengusul, and from whom. */
function ReturnNotice({ card }: { card: CashCard }) {
    return (
        <div className="rounded-md border border-destructive/40 bg-destructive/5 px-3 py-2 text-sm">
            <p className="font-semibold text-destructive">
                Dikembalikan untuk diperbaiki
                {card.returned_from ? ` oleh ${card.returned_from}` : ''}
            </p>
            <p className="mt-0.5">{card.return_note}</p>
            <p className="mt-0.5 text-xs text-muted-foreground">
                {card.returned_by}
                {card.returned_at
                    ? ` · ${formatDateTime(card.returned_at)}`
                    : ''}
            </p>
        </div>
    );
}

/**
 * Hand the card back to its pengusul to be fixed, even after it was
 * approved: from Staf Keuangan, TL Keuangan or the Manager UL.
 */
function ReturnToProposer({
    card,
    onDone,
}: {
    card: CashCard;
    onDone: () => void;
}) {
    const [open, setOpen] = useState(false);
    const form = useForm({ note: '' });

    if (!open) {
        return (
            <Button
                variant="outline"
                className="border-destructive/40 text-destructive hover:bg-destructive/5 hover:text-destructive"
                onClick={() => setOpen(true)}
            >
                <Undo2 className="size-4" />
                Kembalikan ke Pengusul untuk Diperbaiki
            </Button>
        );
    }

    return (
        <div className="space-y-2 rounded-md border border-destructive/40 bg-destructive/5 p-3">
            <Label htmlFor="return-note" className="text-sm font-semibold">
                Kembalikan ke Pengusul untuk Diperbaiki
            </Label>
            <p className="text-xs text-muted-foreground">
                Pengusul memperbaiki lalu mengajukan ulang; cash card kembali
                melewati Manager UL, Staf Keuangan, dan TL Keuangan.
            </p>
            <Textarea
                id="return-note"
                rows={2}
                placeholder="Apa yang perlu diperbaiki (wajib)"
                value={form.data.note}
                onChange={(event) => form.setData('note', event.target.value)}
            />
            <InputError message={form.errors.note} />
            <div className="flex flex-wrap gap-2">
                <Button
                    size="sm"
                    variant="destructive"
                    disabled={form.processing || form.data.note.trim() === ''}
                    onClick={() =>
                        form.post(cashCards.return(card.id).url, {
                            preserveScroll: true,
                            onSuccess: onDone,
                        })
                    }
                >
                    <Undo2 className="size-3.5" />
                    Kembalikan
                </Button>
                <Button
                    size="sm"
                    variant="ghost"
                    disabled={form.processing}
                    onClick={() => setOpen(false)}
                >
                    Batal
                </Button>
            </div>
        </div>
    );
}

/** The Manager UL approves or hands back. */
function ManagerDecision({
    card,
    onDone,
}: {
    card: CashCard;
    onDone: () => void;
}) {
    const form = useForm({ note: '' });

    return (
        <div className="space-y-2 rounded-md border border-primary/30 bg-primary/5 p-3">
            <Label htmlFor="manager-note" className="text-sm font-semibold">
                Keputusan Manager UL
            </Label>
            <Textarea
                id="manager-note"
                rows={2}
                placeholder="Catatan (wajib bila dikembalikan)"
                value={form.data.note}
                onChange={(event) => form.setData('note', event.target.value)}
            />
            <InputError message={form.errors.note} />
            <div className="flex flex-wrap gap-2">
                <Button
                    size="sm"
                    disabled={form.processing}
                    onClick={() =>
                        form.post(cashCards.approve(card.id).url, {
                            preserveScroll: true,
                            onSuccess: onDone,
                        })
                    }
                >
                    <CheckCircle2 className="size-3.5" />
                    Setujui
                </Button>
                <Button
                    size="sm"
                    variant="outline"
                    disabled={form.processing || form.data.note.trim() === ''}
                    onClick={() =>
                        form.post(cashCards.return(card.id).url, {
                            preserveScroll: true,
                            onSuccess: onDone,
                        })
                    }
                >
                    <RotateCcw className="size-3.5" />
                    Kembalikan ke Pengusul
                </Button>
            </div>
        </div>
    );
}

/** The PIC Keuangan gives it a PRK and a COA. */
function FinanceForm({
    card,
    prkOptions,
    coaOptions,
    onDone,
}: {
    card: CashCard;
    prkOptions: PrkOption[];
    coaOptions: CoaOption[];
    onDone: () => void;
}) {
    const form = useForm({
        prk_number: card.prk_number ?? '',
        coa_code: card.coa_code ?? '',
        submit: false,
    });
    const prk = prkOptions.find(
        (option) => option.value === form.data.prk_number,
    );
    const coa = coaOptions.find(
        (option) => option.value === form.data.coa_code,
    );

    const save = (submit: boolean) => {
        form.transform((data) => ({ ...data, submit }));
        form.put(cashCards.finance(card.id).url, {
            preserveScroll: true,
            onSuccess: () => submit && onDone(),
        });
    };

    return (
        <div className="space-y-3 rounded-md border border-primary/30 bg-primary/5 p-3">
            <p className="text-sm font-semibold">PRK & COA (Staf Keuangan)</p>
            {card.finance_return_note && (
                <p className="rounded-sm bg-destructive/10 px-2 py-1.5 text-xs text-destructive">
                    Dikembalikan TL Keuangan: {card.finance_return_note}
                </p>
            )}
            <div className="grid gap-1.5">
                <Label htmlFor="cc-prk">Nomor PRK</Label>
                <Select
                    value={form.data.prk_number}
                    onValueChange={(value) => form.setData('prk_number', value)}
                >
                    <SelectTrigger id="cc-prk" className="w-full">
                        <SelectValue placeholder="Pilih PRK yang tersedia" />
                    </SelectTrigger>
                    <SelectContent>
                        {prkOptions.map((option) => (
                            <SelectItem key={option.value} value={option.value}>
                                {option.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                {prk && (
                    <p className="rounded-sm bg-card px-2 py-1.5 text-xs">
                        <span className="text-muted-foreground">
                            Deskripsi PRK:{' '}
                        </span>
                        {prk.description ?? '—'}
                    </p>
                )}
                <InputError message={form.errors.prk_number} />
            </div>
            <div className="grid gap-1.5">
                <Label htmlFor="cc-coa">Nomor COA</Label>
                <Select
                    value={form.data.coa_code}
                    onValueChange={(value) => form.setData('coa_code', value)}
                >
                    <SelectTrigger id="cc-coa" className="w-full font-mono">
                        <SelectValue placeholder="Pilih COA aktif" />
                    </SelectTrigger>
                    <SelectContent>
                        {coaOptions.map((option) => (
                            <SelectItem key={option.value} value={option.value}>
                                <span className="font-mono">
                                    {option.label}
                                </span>
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                {coa && (
                    <div className="rounded-sm bg-card px-2 py-1.5 text-xs">
                        {coa.description && (
                            <p className="font-medium">{coa.description}</p>
                        )}
                        {coa.summary && (
                            <p className="text-muted-foreground">
                                {coa.summary}
                            </p>
                        )}
                        {coa.workDirector && (
                            <p className="text-muted-foreground">
                                Bidang: {coa.workDirector}
                            </p>
                        )}
                    </div>
                )}
                <InputError message={form.errors.coa_code} />
            </div>
            <div className="flex flex-wrap gap-2">
                <Button
                    size="sm"
                    variant="outline"
                    disabled={form.processing}
                    onClick={() => save(false)}
                >
                    <Save className="size-3.5" />
                    Simpan
                </Button>
                <Button
                    size="sm"
                    disabled={
                        form.processing ||
                        form.data.prk_number === '' ||
                        form.data.coa_code === ''
                    }
                    onClick={() => save(true)}
                >
                    <Send className="size-3.5" />
                    Ajukan ke TL Keuangan
                </Button>
            </div>
        </div>
    );
}

/** TL Keuangan processes it, or hands it back to the staff. */
function LeadDecision({
    card,
    onDone,
}: {
    card: CashCard;
    onDone: () => void;
}) {
    const form = useForm({ note: '' });

    return (
        <div className="space-y-2 rounded-md border border-primary/30 bg-primary/5 p-3">
            <p className="text-sm font-semibold">Proses TL Keuangan</p>
            <Textarea
                rows={2}
                placeholder="Catatan (wajib bila dikembalikan)"
                aria-label="Catatan TL Keuangan"
                value={form.data.note}
                onChange={(event) => form.setData('note', event.target.value)}
            />
            <InputError message={form.errors.note} />
            <div className="flex flex-wrap gap-2">
                <Button
                    size="sm"
                    disabled={form.processing}
                    onClick={() =>
                        router.post(
                            cashCards.process(card.id).url,
                            {},
                            { preserveScroll: true, onSuccess: onDone },
                        )
                    }
                >
                    <CheckCircle2 className="size-3.5" />
                    Proses Selesai
                </Button>
                <Button
                    size="sm"
                    variant="outline"
                    disabled={form.processing || form.data.note.trim() === ''}
                    onClick={() =>
                        form.post(cashCards.returnFinance(card.id).url, {
                            preserveScroll: true,
                            onSuccess: onDone,
                        })
                    }
                >
                    <RotateCcw className="size-3.5" />
                    Kembalikan ke Staf Keuangan
                </Button>
            </div>
        </div>
    );
}

CashCardIndex.layout = {
    breadcrumbs: [{ title: 'Cash Card', href: cashCards.index() }],
};
