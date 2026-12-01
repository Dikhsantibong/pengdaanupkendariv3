<?php

namespace Tests\Feature\Procurements;

use App\Enums\SystemStatus;
use App\Models\Procurement;
use App\Models\ProgressStatus;
use App\Models\User;
use App\Models\WorkDirector;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ArchivedProcurementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MasterDataSeeder::class);
    }

    public function test_cancelled_and_deleted_procurements_appear_on_dedicated_page_without_double_counting(): void
    {
        $administrator = User::factory()->administrator()->create();
        $division = WorkDirector::query()->firstOrFail();

        $active = Procurement::factory()->create([
            'name' => 'Pengadaan Aktif Biasa',
            'work_director_id' => $division->id,
        ]);

        $cancelled = Procurement::factory()->create([
            'name' => 'Pengadaan Dibatalkan',
            'work_director_id' => $division->id,
        ]);
        $this->actingAs($administrator)
            ->put(route('procurements.status.update', $cancelled), [
                'cancelled' => true,
                'note' => 'Anggaran dialihkan ke kegiatan prioritas.',
            ])
            ->assertRedirect();

        $deleted = Procurement::factory()->create([
            'name' => 'Pengadaan Dihapus',
            'work_director_id' => $division->id,
        ]);
        $deleted->delete();

        $both = Procurement::factory()->create([
            'name' => 'Pengadaan Batal Sekaligus Dihapus',
            'progress_status_id' => ProgressStatus::query()->where('system_key', SystemStatus::Batal->value)->value('id'),
            'work_director_id' => $division->id,
        ]);
        $both->delete();

        $this->actingAs($administrator)
            ->get(route('procurements.archived.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('procurements/archived')
                ->where('tab', 'all')
                ->where('counts', ['all' => 3, 'cancelled' => 1, 'deleted' => 2])
                ->has('procurements.data', 3)
                ->where('procurements.data', fn ($rows): bool => collect($rows)->pluck('id')->doesntContain($active->id)
                    && collect($rows)->firstWhere('id', $cancelled->id)['cancellation_note'] === 'Anggaran dialihkan ke kegiatan prioritas.'
                    && collect($rows)->firstWhere('id', $cancelled->id)['can_uncancel'] === true
                    && collect($rows)->firstWhere('id', $deleted->id)['is_deleted'] === true
                    && collect($rows)->firstWhere('id', $deleted->id)['can_restore'] === true));

        $this->actingAs($administrator)
            ->get(route('procurements.archived.index', ['tab' => 'cancelled']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tab', 'cancelled')
                ->has('procurements.data', 1)
                ->where('procurements.data.0.id', $cancelled->id));

        $this->actingAs($administrator)
            ->get(route('procurements.archived.index', ['tab' => 'deleted']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tab', 'deleted')
                ->has('procurements.data', 2));
    }

    public function test_search_and_division_filters_and_visibility_scope_apply(): void
    {
        $divisionA = WorkDirector::query()->firstOrFail();
        $divisionB = WorkDirector::factory()->create(['name' => 'Bidang Lain']);

        $proposerA = User::factory()->proposer($divisionA)->create();
        $proposerB = User::factory()->proposer($divisionB)->create();
        $administrator = User::factory()->administrator()->create();

        $ownDeleted = Procurement::factory()->create([
            'name' => 'Trafo Unit Satu',
            'work_director_id' => $divisionA->id,
            'created_by' => $proposerA->id,
        ]);
        $ownDeleted->delete();

        $otherDeleted = Procurement::factory()->create([
            'name' => 'Panel Listrik Dua',
            'work_director_id' => $divisionB->id,
            'created_by' => $proposerB->id,
        ]);
        $otherDeleted->delete();

        // Proposer A sees only their own division's deleted procurement.
        $this->actingAs($proposerA)
            ->get(route('procurements.archived.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('counts', ['all' => 1, 'cancelled' => 0, 'deleted' => 1])
                ->has('procurements.data', 1)
                ->where('procurements.data.0.id', $ownDeleted->id)
                ->where('procurements.data.0.can_restore', false));

        // Administrator can filter by search and division.
        $this->actingAs($administrator)
            ->get(route('procurements.archived.index', ['search' => 'Panel', 'work_director_id' => $divisionB->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('counts', ['all' => 1, 'cancelled' => 0, 'deleted' => 1])
                ->has('procurements.data', 1)
                ->where('procurements.data.0.id', $otherDeleted->id));
    }

    public function test_authorized_user_can_restore_deleted_procurement_and_unauthorized_is_forbidden(): void
    {
        $planner = User::factory()->planner()->create();
        $teamLeader = User::factory()->teamLeaderPengadaan()->create();

        $deleted = Procurement::factory()->plannedBy($planner)->create([
            'name' => 'Pengadaan Terhapus Uji Pulihkan',
        ]);
        $deleted->delete();

        // Planner cannot restore deleted procurements.
        $this->actingAs($planner)
            ->post(route('procurements.archived.restore', $deleted))
            ->assertForbidden();
        $this->assertSoftDeleted($deleted);

        // TL Pengadaan restores it back to active procurements.
        $this->actingAs($teamLeader)
            ->post(route('procurements.archived.restore', $deleted))
            ->assertRedirect();

        $this->assertNotSoftDeleted($deleted);
        $this->assertDatabaseHas('procurement_activities', [
            'procurement_id' => $deleted->id,
            'description' => 'Pengadaan dipulihkan dari arsip.',
        ]);
    }
}
