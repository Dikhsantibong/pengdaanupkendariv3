<?php

namespace Tests\Feature;

use App\Enums\AmendmentState;
use App\Enums\DeliveryOrderState;
use App\Enums\PaymentApprovalState;
use App\Enums\Permission;
use App\Enums\PlanningApprovalState;
use App\Enums\ProposalState;
use App\Enums\UserRole;
use App\Models\BudgetPlan;
use App\Models\CoaRequest;
use App\Models\Procurement;
use App\Models\ProcurementDeliveryOrder;
use App\Models\User;
use App\Models\WorkDirector;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * The Manager UP watches every job from a dashboard of its own: every step,
 * the budget, amendments and DOs, payments and COA. It opens any job and
 * acts on none.
 */
class ManagerDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_role_starts_with_its_monitoring_rights_only(): void
    {
        $granted = DB::table('role_permissions')
            ->where('role', UserRole::Manager->value)
            ->pluck('permission')
            ->sort()
            ->values()
            ->all();

        $this->assertSame([
            Permission::MenuBudgetPlans->value,
            Permission::MenuDocuments->value,
            Permission::MenuMonitoring->value,
            Permission::MenuPublicMonitoring->value,
            Permission::MenuReports->value,
            Permission::ViewAllProcurements->value,
        ], $granted);

        $this->assertSame('Manager UP', UserRole::Manager->label());
        $this->assertFalse(UserRole::Manager->isSupervisor());
    }

    public function test_the_manager_gets_the_monitoring_dashboard_and_others_keep_theirs(): void
    {
        Procurement::factory()->count(2)->create();
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('manager/dashboard')
                ->where('overview.headline.total', 2)
                ->has('overview.steps', 11)
                ->has('overview.budget.byType', 3)
                ->has('overview.requests.amendments')
                ->has('overview.activities')
                // The analytics of every job, to filter and browse.
                ->where('analytics.kpis.total', 2)
                ->has('table')
                ->where('auth.permissions.menus.monitoring', true)
                ->where('auth.permissions.menus.reports', true)
                ->where('auth.permissions.menus.budget-plans', true)
                ->where('auth.permissions.menus.planning', false)
                ->where('auth.permissions.menus.execution', false)
                ->where('auth.permissions.menus.approvals', false)
                ->where('auth.permissions.createProcurement', false)
                ->where('auth.permissions.manageMasterData', false));

        $this->actingAs(User::factory()->teamLeaderPengadaan()->create())
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->where('profile', 'manajemen'));
    }

    public function test_the_overview_counts_every_step_request_payment_and_budget(): void
    {
        $division = WorkDirector::factory()->create(['name' => 'Bidang Operasi']);
        $job = fn (array $attributes = []): Procurement => Procurement::factory()->create([
            'work_director_id' => $division->id,
            ...$attributes,
        ]);

        $job(['proposal_state' => ProposalState::MenungguPersetujuanTl]);
        $job(['proposal_state' => ProposalState::MenungguPersetujuan]);
        $job(['planning_approval_state' => PlanningApprovalState::MenungguPersetujuan, 'hpe_value' => 10_000_000]);
        $running = $job([
            'planning_approval_state' => PlanningApprovalState::Disetujui,
            'value_after_negotiation' => 8_000_000,
            'target_completion_date' => now()->subDays(3),
        ]);
        $job([
            'planning_approval_state' => PlanningApprovalState::Disetujui,
            'finance_submitted_at' => now(),
            'handover_approval_state' => PlanningApprovalState::Disetujui,
            'payment_approval_state' => PaymentApprovalState::MenungguAsman,
        ]);
        $job([
            'planning_approval_state' => PlanningApprovalState::Disetujui,
            'finance_submitted_at' => now(),
            'payment_approval_state' => PaymentApprovalState::Disetujui,
            'value_after_negotiation' => 5_000_000,
            'completed_at' => now(),
        ]);

        $running->amendments()->forceCreate(['sequence' => 1, 'state' => AmendmentState::MenungguTerbit]);
        $running->amendments()->forceCreate(['sequence' => 2, 'state' => AmendmentState::Disetujui]);
        ProcurementDeliveryOrder::factory()->for($running)->create(['state' => DeliveryOrderState::DiRendan]);

        CoaRequest::factory()->pending()->create();
        CoaRequest::factory()->active()->create();

        BudgetPlan::factory()->create(['work_director_id' => $division->id, 'ai_plan_value' => 100_000_000, 'realization_value' => 25_000_000]);

        $this->actingAs(User::factory()->manager()->create())
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('overview.headline.total', 6)
                // Rupiah travel as JSON numbers, so compared by value.
                ->where('overview.headline.contractValue', fn ($value) => (float) $value === 13_000_000.0)
                ->where('overview.headline.paidValue', fn ($value) => (float) $value === 5_000_000.0)
                ->where('overview.steps', fn ($steps) => collect($steps)->pluck('total', 'key')->only([
                    'usulan_tl', 'usulan_asman', 'perencanaan_review', 'pelaksanaan', 'pembayaran', 'selesai',
                ])->all() === [
                    'usulan_tl' => 1,
                    'usulan_asman' => 1,
                    'perencanaan_review' => 1,
                    'pelaksanaan' => 1,
                    'pembayaran' => 1,
                    'selesai' => 1,
                ])
                ->where('overview.requests.amendments.waiting', 1)
                ->where('overview.requests.amendments.issued', 1)
                ->where('overview.requests.deliveryOrders.process', 1)
                ->where('overview.payments.awaitingAsman', 1)
                ->where('overview.payments.paid', 1)
                ->where('overview.coa.pending', 1)
                ->where('overview.coa.active', 1)
                ->where('overview.overdue.total', 1)
                ->where('overview.overdue.items.0.id', $running->id)
                ->where('overview.budget.count', 1)
                ->where('overview.budget.planned', fn ($value) => (float) $value === 100_000_000.0)
                ->where('overview.budget.realization', fn ($value) => (float) $value === 25_000_000.0)
                ->where('overview.divisions.0.name', 'Bidang Operasi')
                ->where('overview.divisions.0.total', 6));
    }

    public function test_the_manager_opens_any_job_and_its_monitoring_but_acts_on_nothing(): void
    {
        $this->seed(MasterDataSeeder::class);
        $procurement = Procurement::factory()->planningApproved()->create();
        $procurement->amendments()->forceCreate(['sequence' => 1, 'state' => AmendmentState::MenungguTerbit]);
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager)->get(route('procurements.index'))->assertOk();
        $this->actingAs($manager)
            ->get(route('procurements.show', $procurement))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('can', fn ($can) => collect($can)->filter(fn ($allowed) => $allowed === true)->isEmpty())
                ->where('amendments.0.can', fn ($can) => collect($can)->filter()->isEmpty()));

        foreach (['monitoring.index', 'monitoring.amendments', 'monitoring.delivery-orders', 'monitoring.contracts', 'budget-plans.index', 'reports.index'] as $page) {
            $this->actingAs($manager)->get(route($page))->assertOk();
        }

        // The working boards and every change stay closed.
        foreach (['planning.index', 'execution.index', 'approvals.index', 'users.index', 'access-rights.index'] as $page) {
            $this->actingAs($manager)->get(route($page))->assertForbidden();
        }

        $this->actingAs($manager)->get(route('procurements.create'))->assertForbidden();
        $this->actingAs($manager)->put(route('procurements.update', $procurement), ['name' => 'Diubah']);
        foreach (['update', 'delete', 'assignPlanner', 'assignExecutor', 'reviewPlanning', 'updateStatus'] as $ability) {
            $this->assertFalse($manager->can($ability, $procurement), $ability);
        }
        $this->actingAs($manager)
            ->delete(route('procurements.destroy', $procurement))
            ->assertForbidden();
        $this->assertNotSame('Diubah', $procurement->refresh()->name);
    }

    public function test_the_administrator_can_create_a_manager_account(): void
    {
        $this->actingAs(User::factory()->administrator()->create())
            ->post(route('users.store'), [
                'name' => 'Manager UP',
                'email' => 'manager.baru@upkendari.test',
                'role' => UserRole::Manager->value,
                'position' => 'Manager UP',
                'password' => 'password-kuat-123',
                'password_confirmation' => 'password-kuat-123',
                'is_active' => true,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(UserRole::Manager, User::query()->where('email', 'manager.baru@upkendari.test')->value('role'));
    }
}
