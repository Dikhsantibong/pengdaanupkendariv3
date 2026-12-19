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

    public function test_pemantau_ul_sees_only_its_tagged_units_not_sibling_units_in_same_ul(): void
    {
        $bauBauUnit = TargetUnit::factory()->create(['name' => 'PLTD Bau Bau']);
        $erekeUnit = TargetUnit::factory()->create(['name' => 'PLTD Ereke']);
        $kolakaUnit = TargetUnit::factory()->create(['name' => 'PLTD/G Kolaka']);

        $ownJob = Procurement::factory()->create(['target_unit_id' => $bauBauUnit->id, 'name' => 'Pekerjaan Bau Bau']);
        $siblingJob = Procurement::factory()->create(['target_unit_id' => $erekeUnit->id, 'name' => 'Pekerjaan Ereke']);
        $otherUlJob = Procurement::factory()->create(['target_unit_id' => $kolakaUnit->id, 'name' => 'Pekerjaan Kolaka']);

        $tlBauBau = User::factory()->pemantauUl(UlGroup::BauBau, [$bauBauUnit->id])->create();

        $this->actingAs($tlBauBau)
            ->get(route('ul-monitoring.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('ul-monitoring/index')
                ->where('scopeLabel', 'PLTD Bau Bau')
                ->has('procurements.data', 1)
                ->where('procurements.data.0.id', $ownJob->id)
                ->where('procurements.data.0.name', 'Pekerjaan Bau Bau')
                ->has('unitOptions', 1)
                ->where('unitOptions.0.value', $bauBauUnit->id)
                ->missing('procurements.data.0.hpe_value')
                ->missing('procurements.data.0.value_after_negotiation'));

        $this->actingAs($tlBauBau)
            ->get(route('ul-monitoring.show', $ownJob))
            ->assertOk();

        $this->actingAs($tlBauBau)
            ->get(route('ul-monitoring.show', $siblingJob))
            ->assertForbidden();

        $this->actingAs($tlBauBau)
            ->get(route('ul-monitoring.show', $otherUlJob))
            ->assertForbidden();
    }

    public function test_untagged_pemantau_ul_sees_zero_procurements_and_gets_403_on_detail(): void
    {
        $bauBauUnit = TargetUnit::factory()->create(['name' => 'PLTD Bau Bau']);
        $job = Procurement::factory()->create(['target_unit_id' => $bauBauUnit->id, 'name' => 'Pekerjaan Bau Bau']);

        $untaggedMonitor = User::factory()->pemantauUl(UlGroup::BauBau)->create();

        $this->actingAs($untaggedMonitor)
            ->get(route('ul-monitoring.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('ul-monitoring/index')
                ->where('scopeLabel', 'Belum ada unit ditandai')
                ->has('procurements.data', 0)
                ->has('unitOptions', 0));

        $this->actingAs($untaggedMonitor)
            ->get(route('ul-monitoring.show', $job))
            ->assertForbidden();
    }

    public function test_manager_ul_can_review_all_units_in_its_ul_read_only_without_files_or_values(): void
    {
        $bauBauUnit = TargetUnit::factory()->create(['name' => 'PLTD Bau Bau']);
        $erekeUnit = TargetUnit::factory()->create(['name' => 'PLTD Ereke']);
        $kolakaUnit = TargetUnit::factory()->create(['name' => 'PLTD/G Kolaka']);

        $jobBauBau = Procurement::factory()->create(['target_unit_id' => $bauBauUnit->id, 'name' => 'Pekerjaan Bau Bau']);
        $jobEreke = Procurement::factory()->create(['target_unit_id' => $erekeUnit->id, 'name' => 'Pekerjaan Ereke']);
        $jobKolaka = Procurement::factory()->create(['target_unit_id' => $kolakaUnit->id, 'name' => 'Pekerjaan Kolaka']);

        $managerUl = User::factory()->managerUl(UlGroup::BauBau)->create();

        $this->actingAs($managerUl)
            ->get(route('dashboard'))
            ->assertRedirect(route('cash-cards.index'));

        $response = $this->actingAs($managerUl)
            ->get(route('ul-monitoring.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('ul-monitoring/index')
                ->where('auth.permissions.ulMonitoring', true)
                ->where('auth.permissions.cashCardOnly', true)
                ->where('scopeLabel', UlGroup::BauBau->label())
                ->has('procurements.data', 2)
                ->has('unitOptions', 2)
                ->missing('procurements.data.0.hpe_value')
                ->missing('procurements.data.0.value_after_negotiation'));

        $payload = json_encode($response->viewData('page')['props']);
        $this->assertStringNotContainsString('hpe_value', (string) $payload);
        $this->assertStringNotContainsString('value_after_negotiation', (string) $payload);

        $this->actingAs($managerUl)->get(route('ul-monitoring.show', $jobBauBau))->assertOk();
        $this->actingAs($managerUl)->get(route('ul-monitoring.show', $jobEreke))->assertOk();
        $this->actingAs($managerUl)->get(route('ul-monitoring.show', $jobKolaka))->assertForbidden();

        // Still blocked from regular procurement routes and documents.
        $this->actingAs($managerUl)->get(route('procurements.index'))->assertForbidden();
        $this->actingAs($managerUl)->get(route('procurements.show', $jobBauBau))->assertForbidden();
        $this->actingAs($managerUl)->get(route('documents.index'))->assertForbidden();
    }

    public function test_pengusul_ul_remains_blocked_from_ul_monitoring(): void
    {
        $bauBauUnit = TargetUnit::factory()->create(['name' => 'PLTD Bau Bau']);
        $job = Procurement::factory()->create(['target_unit_id' => $bauBauUnit->id]);
        $managerUl = User::factory()->managerUl(UlGroup::BauBau)->create();
        $pengusulUl = User::factory()->pengusulUl($managerUl)->create();

        $this->actingAs($pengusulUl)->get(route('ul-monitoring.index'))->assertForbidden();
        $this->actingAs($pengusulUl)->get(route('ul-monitoring.show', $job))->assertForbidden();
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

        $monitor = User::factory()->pemantauUl(UlGroup::Poasia, [$unit->id])->create();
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
        $monitor = User::factory()->pemantauUl(UlGroup::WuaWua, [$unit->id])->create();

        $this->actingAs($monitor)->get(route('procurements.index'))->assertForbidden();
        $this->actingAs($monitor)->get(route('procurements.show', $job))->assertForbidden();
        $this->actingAs($monitor)->get(route('cash-cards.index'))->assertForbidden();
        $this->actingAs($monitor)->get(route('documents.index'))->assertForbidden();
        $this->actingAs($monitor)->get(route('proposals.index'))->assertForbidden();
        $this->actingAs($monitor)->get(route('monitoring.index'))->assertForbidden();
        $this->actingAs($monitor)->get(route('users.index'))->assertForbidden();
    }

    public function test_ul_monitor_seeder_creates_41_accounts_idempotently_with_exact_unit_tags(): void
    {
        $bauBau = TargetUnit::factory()->create(['name' => 'PLTD Bau Bau']);
        $ereke = TargetUnit::factory()->create(['name' => 'PLTD Ereke']);
        $raha = TargetUnit::factory()->create(['name' => 'PLTD Raha']);
        $wangiWangi = TargetUnit::factory()->create(['name' => 'PLTD Wangi Wangi']);
        $winning = TargetUnit::factory()->create(['name' => 'PLTD Winning']);
        $kolaka = TargetUnit::factory()->create(['name' => 'PLTD/G Kolaka']);
        $lanipa = TargetUnit::factory()->create(['name' => 'PLTD Lanipa']);
        $sabilambo = TargetUnit::factory()->create(['name' => 'PLTM Sabilambo']);
        $pltgKolaka = TargetUnit::factory()->create(['name' => 'PLTG KOLAKA']);
        $poasia = TargetUnit::factory()->create(['name' => 'PLTD Poasia']);
        $poasiaCont = TargetUnit::factory()->create(['name' => 'PLTD Poasia Containerized']);
        $wuaWua = TargetUnit::factory()->create(['name' => 'PLTD Wua Wua']);
        $langara = TargetUnit::factory()->create(['name' => 'PLTD Langara']);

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

        // Exact unit scoping checks.
        $tlOpsBauBau = User::query()->where('nid', '91162362ZY')->sole();
        $this->assertSame([$bauBau->id], $tlOpsBauBau->monitoredTargetUnitIds());

        $tlEreke = User::query()->where('nid', '9216244TA')->sole();
        $this->assertSame([$ereke->id], $tlEreke->monitoredTargetUnitIds());

        $adminBauBau = User::query()->where('nid', '9817030FBY')->sole();
        $this->assertEqualsCanonicalizing(
            [$bauBau->id, $ereke->id, $raha->id, $wangiWangi->id, $winning->id],
            $adminBauBau->monitoredTargetUnitIds(),
        );

        $tlHarPoasia = User::query()->where('nid', '8908078F')->sole();
        $this->assertEqualsCanonicalizing([$poasia->id, $poasiaCont->id], $tlHarPoasia->monitoredTargetUnitIds());

        $tlKolaka = User::query()->where('nid', '8103022F')->sole();
        $this->assertSame([$kolaka->id], $tlKolaka->monitoredTargetUnitIds());

        $tlLanipa = User::query()->where('nid', '8909038F')->sole();
        $this->assertSame([$lanipa->id], $tlLanipa->monitoredTargetUnitIds());

        $tlSabilambo = User::query()->where('nid', '8104002F')->sole();
        $this->assertSame([$sabilambo->id], $tlSabilambo->monitoredTargetUnitIds());

        $tlPltgKolaka = User::query()->where('nid', '8810054F')->sole();
        $this->assertSame([$pltgKolaka->id], $tlPltgKolaka->monitoredTargetUnitIds());

        $tlWuaWua = User::query()->where('nid', '94161702ZY')->sole();
        $this->assertSame([$wuaWua->id], $tlWuaWua->monitoredTargetUnitIds());

        $tlLangara = User::query()->where('nid', '9615065FY')->sole();
        $this->assertSame([$langara->id], $tlLangara->monitoredTargetUnitIds());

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

    public function test_administrator_can_create_and_update_pemantau_ul_requiring_ul_group_and_target_units(): void
    {
        $admin = User::factory()->administrator()->create();
        $kolaka = TargetUnit::factory()->create(['name' => 'PLTD/G Kolaka']);
        $lanipa = TargetUnit::factory()->create(['name' => 'PLTD Lanipa']);

        $base = [
            'name' => 'Pemantau Baru',
            'nid' => '99881122ZZ',
            'role' => UserRole::PemantauUl->value,
            'position' => 'TL OPERASI KOLAKA',
            'is_active' => true,
            'password' => 'password-kuat-123',
            'password_confirmation' => 'password-kuat-123',
        ];

        $this->actingAs($admin)
            ->post(route('users.store'), $base)
            ->assertSessionHasErrors(['ul_group', 'target_unit_ids']);

        $this->actingAs($admin)
            ->post(route('users.store'), [
                ...$base,
                'ul_group' => UlGroup::Kolaka->value,
                'target_unit_ids' => [],
            ])
            ->assertSessionHasErrors('target_unit_ids');

        $this->actingAs($admin)
            ->post(route('users.store'), [
                ...$base,
                'ul_group' => UlGroup::Kolaka->value,
                'target_unit_ids' => [$kolaka->id],
            ])
            ->assertSessionHasNoErrors();

        $created = User::query()->where('nid', '99881122ZZ')->sole();
        $this->assertSame(UserRole::PemantauUl, $created->role);
        $this->assertSame(UlGroup::Kolaka, $created->ul_group);
        $this->assertSame([$kolaka->id], $created->monitoredTargetUnitIds());

        $this->actingAs($admin)
            ->put(route('users.update', $created), [
                'name' => 'Pemantau Baru',
                'nid' => '99881122ZZ',
                'role' => UserRole::PemantauUl->value,
                'position' => 'TL LANIPA',
                'ul_group' => UlGroup::Kolaka->value,
                'target_unit_ids' => [$lanipa->id],
                'is_active' => true,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame([$lanipa->id], $created->fresh()->monitoredTargetUnitIds());
    }
}
