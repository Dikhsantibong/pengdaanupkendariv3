<?php

namespace Tests\Feature;

use App\Enums\ProcurementStage;
use App\Enums\UlGroup;
use App\Enums\UserRole;
use App\Models\ChecklistItem;
use App\Models\DocumentType;
use App\Models\Procurement;
use App\Models\ProcurementChecklist;
use App\Models\TargetUnit;
use App\Models\User;
use Database\Seeders\UlMonitorUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UlMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_pemantau_ul_redirects_from_dashboard_to_ul_monitoring(): void
    {
        $monitor = User::factory()->pemantauUl(UlGroup::BauBau)->create();

        $this->actingAs($monitor)
            ->get(route('dashboard'))
            ->assertRedirect(route('ul-monitoring.index'));
    }

    public function test_pemantau_ul_sees_only_procurements_for_their_own_ul(): void
    {
        $bauBauUnit = TargetUnit::factory()->create(['name' => 'PLTD Bau Bau']);
        $kolakaUnit = TargetUnit::factory()->create(['name' => 'PLTD/G Kolaka']);

        $ownJob = Procurement::factory()->create(['target_unit_id' => $bauBauUnit->id, 'name' => 'Pekerjaan Bau Bau']);
        $otherJob = Procurement::factory()->create(['target_unit_id' => $kolakaUnit->id, 'name' => 'Pekerjaan Kolaka']);

        $monitor = User::factory()->pemantauUl(UlGroup::BauBau)->create();

        $this->actingAs($monitor)
            ->get(route('ul-monitoring.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('ul-monitoring/index')
                ->has('procurements.data', 1)
                ->where('procurements.data.0.id', $ownJob->id)
                ->where('procurements.data.0.name', 'Pekerjaan Bau Bau')
                ->missing('procurements.data.0.hpe_value')
                ->missing('procurements.data.0.value_after_negotiation'));

        $this->actingAs($monitor)
            ->get(route('ul-monitoring.show', $otherJob))
            ->assertForbidden();
    }

    public function test_pemantau_ul_detail_shows_stages_and_checklists_without_files(): void
    {
        $unit = TargetUnit::factory()->create(['name' => 'PLTD Poasia']);
        $docType = DocumentType::factory()->create(['name' => 'RKS', 'code' => 'rks']);
        $item = ChecklistItem::factory()->create([
            'stage' => ProcurementStage::Perencanaan,
            'name' => 'Penyusunan RKS',
            'is_optional' => false,
        ]);
        $item->documentTypes()->attach($docType->id);

        $job = Procurement::factory()->create([
            'target_unit_id' => $unit->id,
            'name' => 'Pengadaan Filter Poasia',
        ]);

        ProcurementChecklist::query()->create([
            'procurement_id' => $job->id,
            'checklist_item_id' => $item->id,
            'stage' => ProcurementStage::Perencanaan,
            'is_completed' => true,
            'completed_at' => now(),
        ]);

        $monitor = User::factory()->pemantauUl(UlGroup::Poasia)->create();
        $uploader = User::factory()->planner()->create();

        $document = $job->documents()->create([
            'document_type_id' => $docType->id,
            'title' => 'RKS Rahasia',
            'file_name' => 'rahasia-internal.pdf',
            'template_version' => 1,
            'rendered_body' => '<p>Rahasia</p>',
            'generated_by' => $uploader->id,
            'generated_at' => now(),
        ]);

        $document->signedUploads()->create([
            'path' => 'signed/rahasia-internal.pdf',
            'file_name' => 'scan-ttd-rahasia.pdf',
            'size' => 1024,
            'mime' => 'application/pdf',
            'uploaded_by' => $uploader->id,
        ]);

        $response = $this->actingAs($monitor)
            ->get(route('ul-monitoring.show', $job))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('ul-monitoring/show')
                ->where('procurement.id', $job->id)
                ->has('stages', 5)
                ->where('stages.1.key', 'perencanaan')
                ->where('stages.1.items.0.name', 'Penyusunan RKS')
                ->where('stages.1.items.0.is_completed', true)
                ->where('stages.1.items.0.document_status', 'Tervalidasi'));

        $payload = json_encode($response->viewData('page')['props']);
        $this->assertStringNotContainsString('rahasia-internal.pdf', (string) $payload);
        $this->assertStringNotContainsString('scan-ttd-rahasia.pdf', (string) $payload);
        $this->assertStringNotContainsString('preview_url', (string) $payload);
        $this->assertStringNotContainsString('hpe_value', (string) $payload);
    }

    public function test_pemantau_ul_is_blocked_from_procurements_files_and_other_modules(): void
    {
        $unit = TargetUnit::factory()->create(['name' => 'PLTD Wua Wua']);
        $job = Procurement::factory()->create(['target_unit_id' => $unit->id]);
        $monitor = User::factory()->pemantauUl(UlGroup::WuaWua)->create();

        $this->actingAs($monitor)->get(route('procurements.index'))->assertForbidden();
        $this->actingAs($monitor)->get(route('procurements.show', $job))->assertForbidden();
        $this->actingAs($monitor)->get(route('cash-cards.index'))->assertForbidden();
        $this->actingAs($monitor)->get(route('documents.index'))->assertForbidden();
        $this->actingAs($monitor)->get(route('proposals.index'))->assertForbidden();
        $this->actingAs($monitor)->get(route('monitoring.index'))->assertForbidden();
        $this->actingAs($monitor)->get(route('users.index'))->assertForbidden();
    }

    public function test_ul_monitor_seeder_creates_41_accounts_idempotently(): void
    {
        (new UlMonitorUserSeeder)->run();
        (new UlMonitorUserSeeder)->run();

        $accounts = User::query()->where('role', UserRole::PemantauUl->value)->get();

        $this->assertCount(41, $accounts);
        $this->assertSame(25, $accounts->where('is_active', true)->count());
        $this->assertSame(16, $accounts->where('is_active', false)->count());
        $this->assertSame(12, $accounts->where('ul_group', UlGroup::BauBau)->count());
        $this->assertSame(11, $accounts->where('ul_group', UlGroup::Kolaka)->count());
        $this->assertSame(6, $accounts->where('ul_group', UlGroup::Poasia)->count());
        $this->assertSame(12, $accounts->where('ul_group', UlGroup::WuaWua)->count());

        // Leading zero NIDs are preserved as exact strings.
        $this->assertTrue(User::query()->where('nid', '0124129ZJY')->exists());
        $this->assertTrue(User::query()->where('nid', '0124048ZJY')->exists());

        // Active account logs in with NID (case-insensitive) and lands on /pantau-ul.
        $this->post(route('login.store'), [
            'nid' => '9817030fby',
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->get(route('dashboard'))->assertRedirect(route('ul-monitoring.index'));

        $this->post(route('logout'));

        // Inactive account cannot log in.
        $this->post(route('login.store'), [
            'nid' => '0124129ZJY',
            'password' => 'password',
        ]);
        $this->assertGuest();
    }

    public function test_administrator_can_create_pemantau_ul_account_requiring_ul_group(): void
    {
        $admin = User::factory()->administrator()->create();
        $base = [
            'name' => 'Pemantau Baru',
            'nid' => '99881122ZZ',
            'role' => UserRole::PemantauUl->value,
            'position' => 'ADMIN KOLAKA',
            'is_active' => true,
            'password' => 'password-kuat-123',
            'password_confirmation' => 'password-kuat-123',
        ];

        $this->actingAs($admin)
            ->post(route('users.store'), $base)
            ->assertSessionHasErrors('ul_group');

        $this->actingAs($admin)
            ->post(route('users.store'), [...$base, 'ul_group' => UlGroup::Kolaka->value])
            ->assertSessionHasNoErrors();

        $created = User::query()->where('nid', '99881122ZZ')->sole();
        $this->assertSame(UserRole::PemantauUl, $created->role);
        $this->assertSame(UlGroup::Kolaka, $created->ul_group);
    }
}
