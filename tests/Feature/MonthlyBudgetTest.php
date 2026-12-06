<?php

namespace Tests\Feature;

use App\Enums\CashCardState;
use App\Enums\UlGroup;
use App\Enums\UserRole;
use App\Models\CashCard;
use App\Models\MonthlyBudget;
use App\Models\Procurement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * The monthly pagu: the Anggaran role, and only it, sets one figure per
 * month; the cash cards TL Keuangan processes and the procurements Keuangan
 * pays in full spend it, and what is left shows month by month and for the
 * year, on Perencanaan Anggaran and on the Cash Card page.
 */
class MonthlyBudgetTest extends TestCase
{
    use RefreshDatabase;

    protected User $budgeter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->budgeter = User::factory()->role(UserRole::Anggaran)->create();
    }

    /**
     * Twelve monthly figures for a year, keyed by month.
     *
     * @param  array<int, int|float|null>  $overrides
     * @return array<int, int|float|null>
     */
    protected function months(array $overrides = []): array
    {
        return array_replace(array_fill(1, 12, 0), $overrides);
    }

    public function test_the_anggaran_role_sets_the_pagu_of_each_month(): void
    {
        $this->actingAs($this->budgeter)
            ->put(route('budget-plans.monthly-budget'), ['year' => 2026, 'pagu' => $this->months([1 => 100_000_000, 2 => 150_000_000])])
            ->assertSessionHasNoErrors();

        // Only the months given a pagu are kept.
        $this->assertSame(2, MonthlyBudget::query()->count());
        $january = MonthlyBudget::query()->where(['year' => 2026, 'month' => 1])->sole();
        $this->assertSame('100000000.00', $january->pagu_value);
        $this->assertSame($this->budgeter->id, $january->updated_by);

        // Saved again: a changed month is updated, one cleared becomes zero,
        // and nothing is doubled.
        $this->actingAs($this->budgeter)
            ->put(route('budget-plans.monthly-budget'), ['year' => 2026, 'pagu' => $this->months([1 => 120_000_000, 2 => null])])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, MonthlyBudget::query()->count());
        $this->assertSame('120000000.00', MonthlyBudget::query()->where(['year' => 2026, 'month' => 1])->value('pagu_value'));
        $this->assertSame('0.00', MonthlyBudget::query()->where(['year' => 2026, 'month' => 2])->value('pagu_value'));
    }

    public function test_the_pagu_is_checked(): void
    {
        $this->actingAs($this->budgeter)
            ->put(route('budget-plans.monthly-budget'), ['year' => 1999, 'pagu' => $this->months([3 => -5])])
            ->assertSessionHasErrors(['year', 'pagu.3']);

        $this->assertSame(0, MonthlyBudget::query()->count());
    }

    public function test_only_the_anggaran_role_sets_the_pagu(): void
    {
        $manager = User::factory()->managerUl(UlGroup::Kolaka)->create();

        // Not even the administrator.
        foreach ([
            User::factory()->administrator()->create(),
            User::factory()->role(UserRole::Keuangan)->create(),
            User::factory()->role(UserRole::TeamLeaderPengadaan)->create(),
            $manager,
            User::factory()->pengusulUl($manager)->create(),
        ] as $user) {
            $this->actingAs($user)
                ->put(route('budget-plans.monthly-budget'), ['year' => 2026, 'pagu' => $this->months([1 => 1_000])])
                ->assertForbidden();
        }

        $this->assertSame(0, MonthlyBudget::query()->count());

        $this->actingAs($this->budgeter)
            ->put(route('budget-plans.monthly-budget'), ['year' => 2026, 'pagu' => $this->months([1 => 1_000])])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, MonthlyBudget::query()->count());
    }

    public function test_only_processed_cash_cards_spend_the_pagu_of_their_period(): void
    {
        MonthlyBudget::factory()->create(['year' => 2026, 'month' => 3, 'pagu_value' => 100_000_000]);
        MonthlyBudget::factory()->create(['year' => 2026, 'month' => 4, 'pagu_value' => 50_000_000]);
        MonthlyBudget::factory()->create(['year' => 2025, 'month' => 3, 'pagu_value' => 999_000_000]);

        // Processed: they spend the pagu of their period.
        CashCard::factory()->processed()->create(['period_year' => 2026, 'period_month' => 3, 'value' => 30_000_000]);
        CashCard::factory()->processed()->create(['period_year' => 2026, 'period_month' => 3, 'value' => 20_000_000]);
        CashCard::factory()->processed()->create(['period_year' => 2026, 'period_month' => 4, 'value' => 60_000_000]);
        // One raised before cards had a period counts for the month it was processed.
        CashCard::factory()->processed()->create(['period_year' => null, 'period_month' => null, 'value' => 5_000_000, 'processed_at' => '2026-04-10 09:00:00']);
        // Not processed yet, or for another year: nothing spent.
        foreach ([CashCardState::Draft, CashCardState::MenungguManager, CashCardState::Dikembalikan, CashCardState::DiKeuangan, CashCardState::MenungguTlKeuangan] as $state) {
            CashCard::factory()->create(['state' => $state, 'period_year' => 2026, 'period_month' => 3, 'value' => 7_000_000]);
        }
        CashCard::factory()->processed()->create(['period_year' => 2025, 'period_month' => 3, 'value' => 1_000_000]);

        $summary = MonthlyBudget::summary(2026);

        $this->assertSame(['month' => 3, 'pagu' => 100_000_000.0, 'cash_card' => 50_000_000.0, 'procurement' => 0.0, 'used' => 50_000_000.0, 'remaining' => 50_000_000.0], $summary['months'][2]);
        // Overspent: the sisa goes below zero.
        $this->assertSame(['month' => 4, 'pagu' => 50_000_000.0, 'cash_card' => 65_000_000.0, 'procurement' => 0.0, 'used' => 65_000_000.0, 'remaining' => -15_000_000.0], $summary['months'][3]);
        $this->assertSame(['month' => 1, 'pagu' => 0.0, 'cash_card' => 0.0, 'procurement' => 0.0, 'used' => 0.0, 'remaining' => 0.0], $summary['months'][0]);
        $this->assertCount(12, $summary['months']);
        $this->assertSame(['pagu' => 150_000_000.0, 'cash_card' => 115_000_000.0, 'procurement' => 0.0, 'used' => 115_000_000.0, 'remaining' => 35_000_000.0], $summary['totals']);

        $this->assertSame(998_000_000.0, MonthlyBudget::summary(2025)['totals']['remaining']);
    }

    public function test_procurements_paid_in_full_spend_the_pagu_of_the_month_they_were_paid(): void
    {
        MonthlyBudget::factory()->create(['year' => 2026, 'month' => 6, 'pagu_value' => 500_000_000]);

        // Paid in full: the negotiated value, or the HPE when there is none.
        Procurement::factory()->create(['hpe_value' => 300_000_000, 'value_after_negotiation' => 250_000_000, 'payment_completed_at' => '2026-06-15 10:00:00']);
        Procurement::factory()->create(['hpe_value' => 40_000_000, 'value_after_negotiation' => null, 'payment_completed_at' => '2026-06-30 23:00:00']);
        // Not paid yet, or paid another year: nothing spent.
        Procurement::factory()->create(['hpe_value' => 90_000_000, 'value_after_negotiation' => 80_000_000, 'payment_completed_at' => null]);
        Procurement::factory()->create(['hpe_value' => 70_000_000, 'payment_completed_at' => '2025-06-15 10:00:00']);
        // With a processed cash card the same month, both spend it.
        CashCard::factory()->processed()->create(['period_year' => 2026, 'period_month' => 6, 'value' => 10_000_000]);

        $summary = MonthlyBudget::summary(2026);

        $this->assertSame(
            ['month' => 6, 'pagu' => 500_000_000.0, 'cash_card' => 10_000_000.0, 'procurement' => 290_000_000.0, 'used' => 300_000_000.0, 'remaining' => 200_000_000.0],
            $summary['months'][5],
        );
        $this->assertSame(['pagu' => 500_000_000.0, 'cash_card' => 10_000_000.0, 'procurement' => 290_000_000.0, 'used' => 300_000_000.0, 'remaining' => 200_000_000.0], $summary['totals']);
        $this->assertSame(70_000_000.0, MonthlyBudget::summary(2025)['totals']['procurement']);
    }

    public function test_a_card_handed_back_after_processing_gives_its_value_back(): void
    {
        MonthlyBudget::factory()->create(['year' => 2026, 'month' => 5, 'pagu_value' => 40_000_000]);
        $card = CashCard::factory()->processed()->create(['period_year' => 2026, 'period_month' => 5, 'value' => 10_000_000]);

        $this->assertSame(30_000_000.0, MonthlyBudget::summary(2026)['months'][4]['remaining']);

        $card->forceFill(['state' => CashCardState::Dikembalikan, 'processed_at' => null])->save();

        $this->assertSame(40_000_000.0, MonthlyBudget::summary(2026)['months'][4]['remaining']);
    }

    public function test_perencanaan_anggaran_shows_the_pagu_of_the_year_asked_for(): void
    {
        MonthlyBudget::factory()->create(['year' => 2026, 'month' => 1, 'pagu_value' => 10_000_000, 'updated_by' => $this->budgeter->id]);
        MonthlyBudget::factory()->create(['year' => 2027, 'month' => 1, 'pagu_value' => 70_000_000]);
        CashCard::factory()->processed()->create(['period_year' => 2026, 'period_month' => 1, 'value' => 4_000_000]);

        $this->actingAs($this->budgeter)
            ->get(route('budget-plans.index', ['tahun_pagu' => 2026]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('budget-plans/index')
                ->where('canManageBudget', true)
                ->where('monthlyBudget.year', 2026)
                ->where('monthlyBudget.months.0.pagu', 10_000_000)
                ->where('monthlyBudget.months.0.used', 4_000_000)
                ->where('monthlyBudget.months.0.remaining', 6_000_000)
                ->where('monthlyBudget.totals.remaining', 6_000_000)
                ->where('monthlyBudget.updated_by', $this->budgeter->name)
                ->where('budgetYears', fn ($years) => collect($years)->contains(2027)));

        // Without a year, this year's.
        $this->actingAs($this->budgeter)
            ->get(route('budget-plans.index', ['tahun_pagu' => 'x']))
            ->assertInertia(fn (Assert $page) => $page->where('monthlyBudget.year', (int) now()->year));

        // Everyone else sees the pagu but may not change it, the
        // administrator included (who still keeps the PRK rows).
        $this->actingAs(User::factory()->role(UserRole::TeamLeaderPengadaan)->create())
            ->get(route('budget-plans.index', ['tahun_pagu' => 2027]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('canManageBudget', false)
                ->where('monthlyBudget.totals.pagu', 70_000_000));
        $this->actingAs(User::factory()->administrator()->create())
            ->get(route('budget-plans.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('canManage', true)
                ->where('canManageBudget', false));
    }

    public function test_the_cash_card_page_shows_the_pagu_and_what_is_left_of_it(): void
    {
        MonthlyBudget::factory()->create(['year' => 2026, 'month' => 2, 'pagu_value' => 25_000_000]);
        CashCard::factory()->processed()->create(['period_year' => 2026, 'period_month' => 2, 'value' => 5_000_000]);

        $manager = User::factory()->managerUl(UlGroup::WuaWua)->create();

        foreach ([$manager, User::factory()->pengusulUl($manager)->create(), User::factory()->role(UserRole::Keuangan)->create()] as $user) {
            $this->actingAs($user)
                ->get(route('cash-cards.index', ['year' => 2026]))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('cash-cards/index')
                    ->where('budget.year', 2026)
                    ->where('budget.months.1.remaining', 20_000_000)
                    ->where('budget.totals.pagu', 25_000_000)
                    ->where('budget.totals.used', 5_000_000)
                    ->where('budget.totals.remaining', 20_000_000));
        }

        // Without a year filter, this year's.
        $this->actingAs($manager)
            ->get(route('cash-cards.index'))
            ->assertInertia(fn (Assert $page) => $page->where('budget.year', (int) now()->year));
    }
}
