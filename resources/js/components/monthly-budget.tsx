import { router, useForm } from '@inertiajs/react';
import { Save } from 'lucide-react';
import { CurrencyInput } from '@/components/currency-input';
import InputError from '@/components/input-error';
import { MONTHS } from '@/components/period-filter';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { formatCurrency, formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';

/**
 * One month of the pagu: set by Anggaran, spent by processed cash cards and
 * procurements paid in full.
 */
export type MonthlyBudgetMonth = {
    month: number;
    pagu: number;
    cash_card: number;
    procurement: number;
    used: number;
    remaining: number;
};

/** The monthly pagu of a year, as the server sums it up. */
export type MonthlyBudgetSummary = {
    year: number;
    months: MonthlyBudgetMonth[];
    totals: {
        pagu: number;
        cash_card: number;
        procurement: number;
        used: number;
        remaining: number;
    };
    updated_by: string | null;
    updated_at: string | null;
};

/** The share of a pagu spent, as a whole percentage. */
function share(used: number, pagu: number): string {
    if (pagu <= 0) {
        return used > 0 ? '>100%' : '—';
    }

    return `${Math.round((used / pagu) * 100)}%`;
}

/** A small figure card. */
function Figure({
    label,
    value,
    hint,
    tone = 'default',
}: {
    label: string;
    value: number;
    hint?: string;
    tone?: 'default' | 'primary' | 'remaining';
}) {
    const negative = tone === 'remaining' && value < 0;

    return (
        <div
            className={cn(
                'min-w-0 rounded-md border border-border bg-card px-3 py-2.5',
                tone === 'primary' && 'border-l-2 border-l-primary',
                tone === 'remaining' &&
                    (negative
                        ? 'border-l-2 border-l-destructive'
                        : 'border-l-2 border-l-emerald-500'),
            )}
        >
            <p className="truncate text-[11px] font-medium tracking-wide text-muted-foreground uppercase">
                {label}
            </p>
            <p
                className={cn(
                    'tabular truncate text-base leading-tight font-semibold',
                    negative && 'text-destructive',
                    tone === 'remaining' &&
                        !negative &&
                        'text-emerald-700 dark:text-emerald-400',
                )}
                title={formatCurrency(value)}
            >
                {formatCurrency(value)}
            </p>
            {hint && (
                <p className="truncate text-[11px] text-muted-foreground">
                    {hint}
                </p>
            )}
        </div>
    );
}

/**
 * The year's pagu in small cards: the pagu, what processed cash cards and
 * paid procurements spent, and what is left, for the year and for one month
 * of it.
 */
export function MonthlyBudgetCards({
    budget,
    month,
    className,
}: {
    budget: MonthlyBudgetSummary;
    /** The month to show the sisa of; this month when the year is now. */
    month?: number | null;
    className?: string;
}) {
    const now = new Date();
    const shownMonth =
        month ??
        (budget.year === now.getFullYear() ? now.getMonth() + 1 : null);
    const current = shownMonth
        ? budget.months.find((row) => row.month === shownMonth)
        : undefined;

    return (
        <div className={cn('grid grid-cols-2 gap-2 lg:grid-cols-4', className)}>
            <Figure
                label={`Pagu ${budget.year}`}
                value={budget.totals.pagu}
                hint="Akumulasi 12 bulan"
                tone="primary"
            />
            <Figure
                label={`Terpakai ${budget.year}`}
                value={budget.totals.used}
                hint={`${share(budget.totals.used, budget.totals.pagu)} · Cash card ${formatCurrency(budget.totals.cash_card)} · Pengadaan ${formatCurrency(budget.totals.procurement)}`}
            />
            <Figure
                label={`Sisa Anggaran ${budget.year}`}
                value={budget.totals.remaining}
                hint="Pagu tahun − terpakai"
                tone="remaining"
            />
            {current ? (
                <Figure
                    label={`Sisa ${MONTHS[current.month - 1]}`}
                    value={current.remaining}
                    hint={`Pagu ${formatCurrency(current.pagu)}`}
                    tone="remaining"
                />
            ) : (
                <Figure
                    label="Rata-rata pagu / bulan"
                    value={budget.totals.pagu / 12}
                    hint="Pagu tahun ÷ 12"
                />
            )}
        </div>
    );
}

/**
 * The monthly pagu of a year, month by month: the pagu (kept by Anggaran
 * only), what processed cash cards and paid procurements spent, and what is
 * left. Key it by the year and
 * `updated_at`, so a new year or a fresh save brings fresh figures to edit.
 */
export function MonthlyBudgetTable({
    budget,
    years,
    canManage,
    onYearChange,
    saveUrl,
}: {
    budget: MonthlyBudgetSummary;
    years: number[];
    canManage: boolean;
    onYearChange: (year: number) => void;
    saveUrl: string;
}) {
    const paguOf = () =>
        Object.fromEntries(
            budget.months.map((row) => [row.month, row.pagu]),
        ) as Record<number, number>;
    const form = useForm<{ year: number; pagu: Record<number, number> }>({
        year: budget.year,
        pagu: paguOf(),
    });
    const pagu = (month: number) =>
        canManage
            ? (form.data.pagu[month] ?? 0)
            : (budget.months[month - 1]?.pagu ?? 0);
    const totalPagu = budget.months.reduce(
        (sum, row) => sum + pagu(row.month),
        0,
    );
    const totalUsed = budget.totals.used;

    const save = () =>
        form.put(saveUrl, { preserveScroll: true, preserveState: true });

    return (
        <section className="space-y-3 rounded-md border border-border bg-card p-4">
            <div className="flex flex-wrap items-end justify-between gap-3">
                <div className="space-y-0.5">
                    <h2 className="text-base font-semibold">
                        Pagu Anggaran Bulanan
                    </h2>
                    <p className="text-xs text-muted-foreground">
                        Hanya diisi bagian Anggaran. Berkurang otomatis oleh
                        cash card yang <b>Selesai diproses</b> TL Keuangan
                        (sesuai periodenya) dan pengadaan yang{' '}
                        <b>pembayarannya lunas</b> (bulan pelunasan, nilai
                        setelah nego atau HPE).
                        {budget.updated_by &&
                            ` Terakhir diubah ${budget.updated_by}${budget.updated_at ? `, ${formatDate(budget.updated_at)}` : ''}.`}
                    </p>
                </div>
                <div className="flex items-center gap-2">
                    <Select
                        value={String(budget.year)}
                        onValueChange={(value) => onYearChange(Number(value))}
                    >
                        <SelectTrigger className="w-28" aria-label="Tahun pagu">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {years.map((year) => (
                                <SelectItem key={year} value={String(year)}>
                                    {year}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    {canManage && (
                        <Button
                            size="sm"
                            onClick={save}
                            disabled={form.processing || !form.isDirty}
                        >
                            <Save className="size-4" />
                            Simpan Pagu
                        </Button>
                    )}
                </div>
            </div>

            {/* The cards follow the figures being typed. */}
            <MonthlyBudgetCards
                budget={{
                    ...budget,
                    months: budget.months.map((row) => ({
                        ...row,
                        pagu: pagu(row.month),
                        remaining: pagu(row.month) - row.used,
                    })),
                    totals: {
                        ...budget.totals,
                        pagu: totalPagu,
                        remaining: totalPagu - totalUsed,
                    },
                }}
            />

            <div className="overflow-x-auto rounded-md border border-border">
                <table className="w-full min-w-[52rem] text-sm">
                    <thead className="bg-muted/60 text-xs text-muted-foreground">
                        <tr>
                            <th className="px-3 py-2 text-left font-medium">
                                Bulan
                            </th>
                            <th className="w-56 px-3 py-2 text-right font-medium">
                                Pagu
                            </th>
                            <th className="px-3 py-2 text-right font-medium">
                                Cash Card Selesai
                            </th>
                            <th className="px-3 py-2 text-right font-medium">
                                Pengadaan Lunas
                            </th>
                            <th className="px-3 py-2 text-right font-medium">
                                Total Terpakai
                            </th>
                            <th className="px-3 py-2 text-right font-medium">
                                Sisa Anggaran
                            </th>
                            <th className="w-20 px-3 py-2 text-right font-medium">
                                Serapan
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {budget.months.map((row) => {
                            const remaining = pagu(row.month) - row.used;

                            return (
                                <tr
                                    key={row.month}
                                    className="border-t border-border"
                                >
                                    <td className="px-3 py-1.5 font-medium">
                                        {MONTHS[row.month - 1]}
                                    </td>
                                    <td className="px-3 py-1.5 text-right">
                                        {canManage ? (
                                            <CurrencyInput
                                                aria-label={`Pagu ${MONTHS[row.month - 1]}`}
                                                className="h-8"
                                                value={pagu(row.month)}
                                                onValueChange={(value) =>
                                                    form.setData('pagu', {
                                                        ...form.data.pagu,
                                                        [row.month]: value,
                                                    })
                                                }
                                            />
                                        ) : (
                                            <span className="tabular">
                                                {formatCurrency(row.pagu)}
                                            </span>
                                        )}
                                    </td>
                                    <td className="tabular px-3 py-1.5 text-right">
                                        {formatCurrency(row.cash_card)}
                                    </td>
                                    <td className="tabular px-3 py-1.5 text-right">
                                        {formatCurrency(row.procurement)}
                                    </td>
                                    <td className="tabular px-3 py-1.5 text-right font-medium">
                                        {formatCurrency(row.used)}
                                    </td>
                                    <td
                                        className={cn(
                                            'tabular px-3 py-1.5 text-right font-medium',
                                            remaining < 0 && 'text-destructive',
                                        )}
                                    >
                                        {formatCurrency(remaining)}
                                    </td>
                                    <td className="tabular px-3 py-1.5 text-right text-muted-foreground">
                                        {share(row.used, pagu(row.month))}
                                    </td>
                                </tr>
                            );
                        })}
                    </tbody>
                    <tfoot className="border-t-2 border-border bg-muted/40 font-semibold">
                        <tr>
                            <td className="px-3 py-2">Total {budget.year}</td>
                            <td className="tabular px-3 py-2 text-right">
                                {formatCurrency(totalPagu)}
                            </td>
                            <td className="tabular px-3 py-2 text-right">
                                {formatCurrency(budget.totals.cash_card)}
                            </td>
                            <td className="tabular px-3 py-2 text-right">
                                {formatCurrency(budget.totals.procurement)}
                            </td>
                            <td className="tabular px-3 py-2 text-right">
                                {formatCurrency(totalUsed)}
                            </td>
                            <td
                                className={cn(
                                    'tabular px-3 py-2 text-right',
                                    totalPagu - totalUsed < 0 &&
                                        'text-destructive',
                                )}
                            >
                                {formatCurrency(totalPagu - totalUsed)}
                            </td>
                            <td className="tabular px-3 py-2 text-right text-muted-foreground">
                                {share(totalUsed, totalPagu)}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            {Object.entries(form.errors).length > 0 && (
                <InputError message={Object.values(form.errors)[0] as string} />
            )}
        </section>
    );
}

/** Reload the page with another pagu year, keeping the rest of the query. */
export function visitBudgetYear(url: string, param: string, year: number) {
    const next = new URL(window.location.href);
    next.searchParams.set(param, String(year));
    router.get(url, Object.fromEntries(next.searchParams.entries()), {
        preserveScroll: true,
        preserveState: true,
        replace: true,
    });
}

/**
 * The sisa anggaran of every month of the year, in a compact grid that
 * opens on demand.
 */
export function MonthlyRemainingGrid({
    budget,
}: {
    budget: MonthlyBudgetSummary;
}) {
    return (
        <details className="group rounded-md border border-border bg-card">
            <summary className="cursor-pointer px-3 py-2 text-xs font-medium text-muted-foreground select-none hover:text-foreground">
                Lihat pagu & sisa anggaran per bulan ({budget.year})
            </summary>
            <div className="grid grid-cols-2 gap-px border-t border-border bg-border sm:grid-cols-4 lg:grid-cols-6">
                {budget.months.map((row) => (
                    <div key={row.month} className="bg-card px-3 py-2">
                        <p className="text-xs font-semibold">
                            {MONTHS[row.month - 1]}
                        </p>
                        <p className="tabular truncate text-[11px] text-muted-foreground">
                            Pagu {formatCurrency(row.pagu)}
                        </p>
                        <p
                            className="tabular truncate text-[11px] text-muted-foreground"
                            title={`Cash card ${formatCurrency(row.cash_card)} · Pengadaan ${formatCurrency(row.procurement)}`}
                        >
                            Terpakai {formatCurrency(row.used)}
                        </p>
                        <p
                            className={cn(
                                'tabular truncate text-xs font-semibold',
                                row.remaining < 0
                                    ? 'text-destructive'
                                    : 'text-emerald-700 dark:text-emerald-400',
                            )}
                        >
                            Sisa {formatCurrency(row.remaining)}
                        </p>
                    </div>
                ))}
            </div>
        </details>
    );
}
