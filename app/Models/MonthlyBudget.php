<?php

namespace App\Models;

use App\Enums\CashCardState;
use App\Enums\UserRole;
use Carbon\CarbonImmutable;
use Database\Factories\MonthlyBudgetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The pagu of one month, set by the Anggaran role only. Cash cards processed
 * (Selesai) for that month and procurements paid in full that month spend
 * it; what is left is the sisa anggaran.
 *
 * @property int $id
 * @property int $year
 * @property int $month
 * @property string $pagu_value
 * @property int|null $updated_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User|null $updater
 */
#[Fillable(['year', 'month', 'pagu_value', 'updated_by'])]
class MonthlyBudget extends Model
{
    /** @use HasFactory<MonthlyBudgetFactory> */
    use HasFactory;

    /**
     * Who last set it.
     *
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by')->withTrashed();
    }

    /**
     * The pagu of each month of a year, how much was spent of it, and what is
     * left, month by month and for the year.
     *
     * Two things spend it: cash cards once TL Keuangan processed them, for
     * their period (one raised before cards had a period, for the month it
     * was processed); and procurements once Keuangan paid them in full, for
     * the month they were paid, at their negotiated value or else their HPE.
     *
     * @return array{
     *     year: int,
     *     months: list<array{month: int, pagu: float, cash_card: float, procurement: float, used: float, remaining: float}>,
     *     totals: array{pagu: float, cash_card: float, procurement: float, used: float, remaining: float},
     *     updated_by: string|null,
     *     updated_at: string|null,
     * }
     */
    public static function summary(int $year): array
    {
        $budgets = self::query()->with('updater:id,name')->where('year', $year)->get()->keyBy('month');

        $cashCards = array_fill(1, 12, 0.0);
        CashCard::query()
            ->where('state', CashCardState::Selesai->value)
            ->where(fn ($query) => $query
                ->where('period_year', $year)
                ->orWhere(fn ($query) => $query->whereNull('period_year')->whereNotNull('processed_at')))
            ->get(['id', 'value', 'period_year', 'period_month', 'processed_at'])
            ->each(function (CashCard $card) use ($year, &$cashCards): void {
                [$cardYear, $cardMonth] = $card->period_year !== null
                    ? [(int) $card->period_year, (int) $card->period_month]
                    : [(int) $card->processed_at?->year, (int) $card->processed_at?->month];

                if ($cardYear === $year && $cardMonth >= 1 && $cardMonth <= 12) {
                    $cashCards[$cardMonth] += (float) $card->value;
                }
            });

        $procurements = array_fill(1, 12, 0.0);
        Procurement::query()
            ->whereBetween('payment_completed_at', [
                CarbonImmutable::create($year)->startOfYear(),
                CarbonImmutable::create($year)->endOfYear(),
            ])
            ->get(['id', 'hpe_value', 'value_after_negotiation', 'payment_completed_at'])
            ->each(function (Procurement $procurement) use (&$procurements): void {
                $month = (int) $procurement->payment_completed_at?->month;

                if ($month >= 1 && $month <= 12) {
                    $procurements[$month] += (float) ($procurement->value_after_negotiation ?? $procurement->hpe_value);
                }
            });

        $months = [];
        foreach (range(1, 12) as $month) {
            $pagu = (float) ($budgets->get($month)->pagu_value ?? 0);
            $used = $cashCards[$month] + $procurements[$month];
            $months[] = [
                'month' => $month,
                'pagu' => $pagu,
                'cash_card' => $cashCards[$month],
                'procurement' => $procurements[$month],
                'used' => $used,
                'remaining' => $pagu - $used,
            ];
        }

        $pagu = array_sum(array_column($months, 'pagu'));
        $spent = array_sum(array_column($months, 'used'));
        $latest = $budgets->sortByDesc('updated_at')->first();

        return [
            'year' => $year,
            'months' => $months,
            'totals' => [
                'pagu' => $pagu,
                'cash_card' => array_sum($cashCards),
                'procurement' => array_sum($procurements),
                'used' => $spent,
                'remaining' => $pagu - $spent,
            ],
            'updated_by' => $latest?->updater?->name,
            'updated_at' => $latest?->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Whether the user sets the monthly pagu: the Anggaran role only.
     */
    public static function isKeptBy(User $user): bool
    {
        return $user->role === UserRole::Anggaran;
    }

    /**
     * The years to pick from: those with a pagu, and around now.
     *
     * @return list<int>
     */
    public static function years(): array
    {
        $now = (int) now()->year;

        return array_values(self::query()->distinct()->pluck('year')
            ->map(fn (mixed $year): int => (int) $year)
            ->merge([$now - 1, $now, $now + 1])
            ->unique()
            ->sortDesc()
            ->all());
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'month' => 'integer',
            'pagu_value' => 'decimal:2',
        ];
    }
}
