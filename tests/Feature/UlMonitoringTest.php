<?php

namespace Tests\Feature;

use App\Enums\PlanningApprovalState;
use App\Enums\StatusCategory;
use App\Enums\SystemStatus;
use App\Enums\UlGroup;
use App\Enums\UserRole;
use App\Models\ContractNumberFormat;
use App\Models\DocumentType;
use App\Models\Procurement;
use App\Models\ProgressStatus;
use App\Models\TargetUnit;
use App\Models\User;
use App\Notifications\ContractExpiringNotification;
use Carbon\CarbonImmutable;
use Database\Seeders\UlMonitorUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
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

    public function test_pemantau_ul_sees_only_its_tagged_units_with_minimal_fields(): void
    {
        $bauBauUnit = TargetUnit::factory()->create(['name' => 'PLTD Bau Bau']);
        $erekeUnit = TargetUnit::factory()->create(['name' => 'PLTD Ereke']);
        $kolakaUnit = TargetUnit::factory()->create(['name' => 'PLTD/G Kolaka']);

        $ownJob = Procurement::factory()->create(['target_unit_id' => $bauBauUnit->id, 'name' => 'Pekerjaan Bau Bau']);
        Procurement::factory()->create(['target_unit_id' => $erekeUnit->id, 'name' => 'Pekerjaan Ereke']);
        Procurement::factory()->create(['target_unit_id' => $kolakaUnit->id, 'name' => 'Pekerjaan Kolaka']);

        $tlBauBau = User::factory()->pemantauUl(UlGroup::BauBau, [$bauBauUnit->id])->create();

        $response = $this->actingAs($tlBauBau)
            ->get(route('ul-monitoring.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('ul-monitoring/index')
                ->where('scopeLabel', 'PLTD Bau Bau')
                ->where('summary.total', 1)
                ->where('summary.contracted', 0)
                ->has('procurements.data', 1)
                ->where('procurements.data.0.id', $ownJob->id)
                ->where('procurements.data.0.name', 'Pekerjaan Bau Bau')
                ->where('procurements.data.0.is_contracted', false)
                ->where('procurements.data.0.contract_files', [])
                ->has('unitOptions', 1)
                ->where('unitOptions.0.value', $bauBauUnit->id)
                ->missing('procurements.data.0.stage')
                ->missing('procurements.data.0.stage_label')
                ->missing('procurements.data.0.progress_status')
                ->missing('procurements.data.0.planner')
                ->missing('procurements.data.0.executor')
                ->missing('procurements.data.0.work_director')
                ->missing('procurements.data.0.target_completion_date')
                ->missing('procurements.data.0.checklist_percent')
                ->missing('procurements.data.0.hpe_value')
                ->missing('procurements.data.0.value_after_negotiation')
                ->missing('procurements.data.0.partner_name'));

        $row = $response->viewData('page')['props']['procurements']['data'][0];
        $this->assertEqualsCanonicalizing(
            [
                'id',
                'number',
                'name',
                'contract_format',
                'target_units',
                'is_contracted',
                'is_completed',
                'contract_start_date',
                'contract_end_date',
                'days_remaining',
                'is_expiring_soon',
                'contract_files',
            ],
            array_keys($row),
        );

        // Detail progress page is completely removed.
        $this->actingAs($tlBauBau)
            ->get("/pantau-ul/{$ownJob->id}")
            ->assertNotFound();
    }

    public function test_untagged_pemantau_ul_sees_zero_procurements(): void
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
                ->where('summary.total', 0)
                ->where('summary.contracted', 0)
                ->has('procurements.data', 0)
                ->has('unitOptions', 0));

        $this->actingAs($untaggedMonitor)
            ->get("/pantau-ul/{$job->id}")
            ->assertNotFound();
    }

    public function test_manager_ul_reviews_all_units_in_its_ul_without_detail_or_progress(): void
    {
        $bauBauUnit = TargetUnit::factory()->create(['name' => 'PLTD Bau Bau']);
        $erekeUnit = TargetUnit::factory()->create(['name' => 'PLTD Ereke']);
        $kolakaUnit = TargetUnit::factory()->create(['name' => 'PLTD/G Kolaka']);

        $jobBauBau = Procurement::factory()->create(['target_unit_id' => $bauBauUnit->id, 'name' => 'Pekerjaan Bau Bau']);
        Procurement::factory()->create(['target_unit_id' => $erekeUnit->id, 'name' => 'Pekerjaan Ereke']);
        Procurement::factory()->create(['target_unit_id' => $kolakaUnit->id, 'name' => 'Pekerjaan Kolaka']);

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
                ->where('summary.total', 2)
                ->has('procurements.data', 2)
                ->has('unitOptions', 2));

        $payload = json_encode($response->viewData('page')['props']);
        $this->assertStringNotContainsString('hpe_value', (string) $payload);
        $this->assertStringNotContainsString('value_after_negotiation', (string) $payload);
        $this->assertStringNotContainsString('progress_status', (string) $payload);
        $this->assertStringNotContainsString('checklist_percent', (string) $payload);

        // Detail progress URL removed for Manager UL too.
        $this->actingAs($managerUl)->get("/pantau-ul/{$jobBauBau->id}")->assertNotFound();

        // Still blocked from regular procurement routes and documents.
        $this->actingAs($managerUl)->get(route('procurements.index'))->assertForbidden();
        $this->actingAs($managerUl)->get(route('procurements.show', $jobBauBau))->assertForbidden();
        $this->actingAs($managerUl)->get(route('documents.index'))->assertForbidden();
    }

    public function test_contracted_status_filter_and_signed_contract_download_security(): void
    {
        Storage::fake('local');

        $bauBauUnit = TargetUnit::factory()->create(['name' => 'PLTD Bau Bau']);
        $erekeUnit = TargetUnit::factory()->create(['name' => 'PLTD Ereke']);
        $spkType = DocumentType::factory()->create(['name' => 'SPK', 'code' => 'spk', 'family' => 'spk']);
        $rksType = DocumentType::factory()->create(['name' => 'RKS', 'code' => 'rks', 'family' => 'rks']);

        $cancelledStatus = ProgressStatus::factory()->create([
            'name' => 'Batal',
            'category' => StatusCategory::Batal,
            'system_key' => SystemStatus::Batal->value,
        ]);

        $contractedJob = Procurement::factory()->create([
            'target_unit_id' => $bauBauUnit->id,
            'name' => 'Pekerjaan Terkontrak',
            'execution_approval_state' => PlanningApprovalState::Disetujui,
            'finance_submitted_at' => now(),
        ]);
        $inProgressJob = Procurement::factory()->create([
            'target_unit_id' => $bauBauUnit->id,
            'name' => 'Pekerjaan Berjalan',
        ]);
        $cancelledJob = Procurement::factory()->create([
            'target_unit_id' => $bauBauUnit->id,
            'name' => 'Pekerjaan Batal',
            'execution_approval_state' => PlanningApprovalState::Disetujui,
            'finance_submitted_at' => now(),
            'progress_status_id' => $cancelledStatus->id,
        ]);
        $otherUnitJob = Procurement::factory()->create([
            'target_unit_id' => $erekeUnit->id,
            'name' => 'Pekerjaan Ereke Terkontrak',
            'execution_approval_state' => PlanningApprovalState::Disetujui,
            'finance_submitted_at' => now(),
        ]);

        $uploader = User::factory()->planner()->create();

        // Signed SPK contract on contractedJob.
        Storage::disk('local')->put('documents/signed/spk-final.pdf', '%PDF-1.4 contract content');
        $spkDoc = $contractedJob->documents()->create([
            'document_type_id' => $spkType->id,
            'title' => 'SPK Final',
            'file_name' => 'spk-final.pdf',
            'template_version' => 1,
            'rendered_body' => '<p>SPK</p>',
            'generated_by' => $uploader->id,
            'generated_at' => now(),
        ]);
        $spkUpload = $spkDoc->signedUploads()->create([
            'path' => 'documents/signed/spk-final.pdf',
            'file_name' => 'SPK-TTD.pdf',
            'size' => 24,
            'mime' => 'application/pdf',
            'uploaded_by' => $uploader->id,
        ]);

        // Non-contract RKS file on contractedJob must NOT be exposed or downloadable.
        Storage::disk('local')->put('documents/signed/rks-rahasia.pdf', '%PDF-1.4 rks content');
        $rksDoc = $contractedJob->documents()->create([
            'document_type_id' => $rksType->id,
            'title' => 'RKS Rahasia',
            'file_name' => 'rks-rahasia.pdf',
            'template_version' => 1,
            'rendered_body' => '<p>RKS</p>',
            'generated_by' => $uploader->id,
            'generated_at' => now(),
        ]);
        $rksUpload = $rksDoc->signedUploads()->create([
            'path' => 'documents/signed/rks-rahasia.pdf',
            'file_name' => 'RKS-RAHASIA.pdf',
            'size' => 20,
            'mime' => 'application/pdf',
            'uploaded_by' => $uploader->id,
        ]);

        // Signed SPK on inProgressJob (not yet contracted -> download blocked).
        Storage::disk('local')->put('documents/signed/spk-draft.pdf', '%PDF-1.4 draft spk');
        $draftSpkDoc = $inProgressJob->documents()->create([
            'document_type_id' => $spkType->id,
            'title' => 'SPK Belum Disetujui',
            'file_name' => 'spk-draft.pdf',
            'template_version' => 1,
            'rendered_body' => '<p>SPK</p>',
            'generated_by' => $uploader->id,
            'generated_at' => now(),
        ]);
        $draftSpkUpload = $draftSpkDoc->signedUploads()->create([
            'path' => 'documents/signed/spk-draft.pdf',
            'file_name' => 'SPK-DRAFT.pdf',
            'size' => 20,
            'mime' => 'application/pdf',
            'uploaded_by' => $uploader->id,
        ]);

        // Signed SPK on other unit job (outside TL Bau Bau's tagged unit).
        Storage::disk('local')->put('documents/signed/spk-ereke.pdf', '%PDF-1.4 ereke spk');
        $erekeSpkDoc = $otherUnitJob->documents()->create([
            'document_type_id' => $spkType->id,
            'title' => 'SPK Ereke',
            'file_name' => 'spk-ereke.pdf',
            'template_version' => 1,
            'rendered_body' => '<p>SPK</p>',
            'generated_by' => $uploader->id,
            'generated_at' => now(),
        ]);
        $erekeSpkUpload = $erekeSpkDoc->signedUploads()->create([
            'path' => 'documents/signed/spk-ereke.pdf',
            'file_name' => 'SPK-EREKE.pdf',
            'size' => 20,
            'mime' => 'application/pdf',
            'uploaded_by' => $uploader->id,
        ]);

        $managerUl = User::factory()->managerUl(UlGroup::BauBau)->create();
        $tlBauBau = User::factory()->pemantauUl(UlGroup::BauBau, [$bauBauUnit->id])->create();
        $pengusulUl = User::factory()->pengusulUl($managerUl)->create();
        $regularUser = User::factory()->role(UserRole::Pengusul)->create();

        // Filter contracted=1 shows only the contracted job (excludes in-progress & cancelled).
        $response = $this->actingAs($tlBauBau)
            ->get(route('ul-monitoring.index', ['contracted' => '1']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.total', 3)
                ->where('summary.contracted', 1)
                ->has('procurements.data', 1)
                ->where('procurements.data.0.id', $contractedJob->id)
                ->where('procurements.data.0.is_contracted', true)
                ->has('procurements.data.0.contract_files', 1)
                ->where('procurements.data.0.contract_files.0.id', $spkUpload->id));

        $payload = json_encode($response->viewData('page')['props']);
        $this->assertStringNotContainsString('RKS-RAHASIA.pdf', (string) $payload);
        $this->assertStringNotContainsString('rks-rahasia.pdf', (string) $payload);

        // Cancelled job is NOT marked contracted.
        $this->assertFalse(
            collect($this->actingAs($tlBauBau)->get(route('ul-monitoring.index'))->viewData('page')['props']['procurements']['data'])
                ->firstWhere('id', $cancelledJob->id)['is_contracted'],
        );

        // Manager UL and tagged TL UL can download the signed contract PDF as attachment.
        foreach ([$managerUl, $tlBauBau] as $viewer) {
            $download = $this->actingAs($viewer)
                ->get(route('ul-monitoring.contract', [$contractedJob, $spkUpload]))
                ->assertOk();

            $this->assertStringContainsString('attachment', (string) $download->headers->get('Content-Disposition'));
        }

        // Non-contract upload (RKS) returns 404.
        $this->actingAs($managerUl)
            ->get(route('ul-monitoring.contract', [$contractedJob, $rksUpload]))
            ->assertNotFound();

        // Uncontracted procurement returns 403.
        $this->actingAs($managerUl)
            ->get(route('ul-monitoring.contract', [$inProgressJob, $draftSpkUpload]))
            ->assertForbidden();

        // Outside tagged unit returns 403 for TL Bau Bau, but 200 for Manager UL Bau Bau.
        $this->actingAs($tlBauBau)
            ->get(route('ul-monitoring.contract', [$otherUnitJob, $erekeSpkUpload]))
            ->assertForbidden();
        $this->actingAs($managerUl)
            ->get(route('ul-monitoring.contract', [$otherUnitJob, $erekeSpkUpload]))
            ->assertOk();

        // Pengusul UL and other roles are forbidden from downloading via /pantau-ul.
        $this->actingAs($pengusulUl)
            ->get(route('ul-monitoring.contract', [$contractedJob, $spkUpload]))
            ->assertForbidden();
        $this->actingAs($regularUser)
            ->get(route('ul-monitoring.contract', [$contractedJob, $spkUpload]))
            ->assertForbidden();
    }

    public function test_pengusul_ul_remains_blocked_from_ul_monitoring(): void
    {
        $bauBauUnit = TargetUnit::factory()->create(['name' => 'PLTD Bau Bau']);
        $job = Procurement::factory()->create(['target_unit_id' => $bauBauUnit->id]);
        $managerUl = User::factory()->managerUl(UlGroup::BauBau)->create();
        $pengusulUl = User::factory()->pengusulUl($managerUl)->create();

        $this->actingAs($pengusulUl)->get(route('ul-monitoring.index'))->assertForbidden();
        $this->actingAs($pengusulUl)->get("/pantau-ul/{$job->id}")->assertNotFound();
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

    public function test_ul_monitoring_list_filters_by_contract_format_and_excludes_amd_and_do(): void
    {
        $bauBauUnit = TargetUnit::factory()->create(['name' => 'PLTD Bau Bau']);
        $spk = ContractNumberFormat::factory()->create(['code' => 'SPK']);
        $sppl = ContractNumberFormat::factory()->create(['code' => 'SPPL']);
        $pj = ContractNumberFormat::factory()->create(['code' => 'PJ']);
        ContractNumberFormat::factory()->create(['code' => 'Amd', 'for_amendment' => true]);
        ContractNumberFormat::factory()->create(['code' => 'DO', 'for_delivery_order' => true]);

        $spkJob = Procurement::factory()->create(['target_unit_id' => $bauBauUnit->id, 'contract_number_format_id' => $spk->id]);
        Procurement::factory()->create(['target_unit_id' => $bauBauUnit->id, 'contract_number_format_id' => $sppl->id]);
        Procurement::factory()->create(['target_unit_id' => $bauBauUnit->id, 'contract_number_format_id' => $pj->id]);

        $managerUl = User::factory()->managerUl(UlGroup::BauBau)->create();

        $this->actingAs($managerUl)
            ->get(route('ul-monitoring.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.contract_number_format_id', null)
                ->where('contractFormats', fn ($formats) => collect($formats)->pluck('label')->sort()->values()->all() === ['PJ', 'SPK', 'SPPL'])
                ->has('procurements.data', 3));

        $this->actingAs($managerUl)
            ->get(route('ul-monitoring.index', ['contract_number_format_id' => $spk->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.contract_number_format_id', $spk->id)
                ->has('procurements.data', 1)
                ->where('procurements.data.0.id', $spkJob->id));
    }

    public function test_contract_dates_remaining_days_and_expiring_filter_work_for_ul_users(): void
    {
        $bauBauUnit = TargetUnit::factory()->create(['name' => 'PLTD Bau Bau']);
        $today = CarbonImmutable::today();

        // Ends in 5 days (day 1 inclusive => duration 6 starting today).
        $expiringJob = Procurement::factory()->create([
            'target_unit_id' => $bauBauUnit->id,
            'name' => 'Kontrak Hampir Habis',
            'execution_approval_state' => PlanningApprovalState::Disetujui,
            'finance_submitted_at' => now(),
            'execution_start_date' => $today,
            'execution_duration_days' => 6,
        ]);

        // Ended 2 days ago.
        $overdueJob = Procurement::factory()->create([
            'target_unit_id' => $bauBauUnit->id,
            'name' => 'Kontrak Lewat Tempo',
            'execution_approval_state' => PlanningApprovalState::Disetujui,
            'finance_submitted_at' => now(),
            'execution_start_date' => $today->subDays(10),
            'execution_duration_days' => 9,
        ]);

        // Ends in 30 days (outside 14-day warning window).
        $healthyJob = Procurement::factory()->create([
            'target_unit_id' => $bauBauUnit->id,
            'name' => 'Kontrak Masih Lama',
            'execution_approval_state' => PlanningApprovalState::Disetujui,
            'finance_submitted_at' => now(),
            'execution_start_date' => $today,
            'execution_duration_days' => 31,
        ]);

        // Completed contract must NOT be counted as expiring.
        Procurement::factory()->create([
            'target_unit_id' => $bauBauUnit->id,
            'name' => 'Kontrak Sudah Selesai',
            'execution_approval_state' => PlanningApprovalState::Disetujui,
            'finance_submitted_at' => now(),
            'completed_at' => now(),
            'execution_start_date' => $today->subDays(10),
            'execution_duration_days' => 11,
        ]);

        // Uncontracted job must NOT expose contract dates or remaining days.
        $uncontractedJob = Procurement::factory()->create([
            'target_unit_id' => $bauBauUnit->id,
            'name' => 'Belum Kontrak',
            'execution_start_date' => $today,
            'execution_duration_days' => 5,
        ]);

        $tlBauBau = User::factory()->pemantauUl(UlGroup::BauBau, [$bauBauUnit->id])->create();

        $allResponse = $this->actingAs($tlBauBau)
            ->get(route('ul-monitoring.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('warningDays', 14)
                ->where('summary.total', 5)
                ->where('summary.contracted', 4)
                ->where('summary.expiring_soon', 2)
                ->where('summary.expired', 1));

        $rows = collect($allResponse->viewData('page')['props']['procurements']['data'])->keyBy('id');

        $this->assertSame($today->toDateString(), $rows[$expiringJob->id]['contract_start_date']);
        $this->assertSame($today->addDays(5)->toDateString(), $rows[$expiringJob->id]['contract_end_date']);
        $this->assertSame(5, $rows[$expiringJob->id]['days_remaining']);
        $this->assertTrue($rows[$expiringJob->id]['is_expiring_soon']);

        $this->assertSame(-2, $rows[$overdueJob->id]['days_remaining']);
        $this->assertTrue($rows[$overdueJob->id]['is_expiring_soon']);

        $this->assertSame(30, $rows[$healthyJob->id]['days_remaining']);
        $this->assertFalse($rows[$healthyJob->id]['is_expiring_soon']);

        $this->assertNull($rows[$uncontractedJob->id]['contract_start_date']);
        $this->assertNull($rows[$uncontractedJob->id]['contract_end_date']);
        $this->assertNull($rows[$uncontractedJob->id]['days_remaining']);
        $this->assertFalse($rows[$uncontractedJob->id]['is_expiring_soon']);

        // Expiring filter returns only the 2 active expiring/overdue contracts.
        $this->actingAs($tlBauBau)
            ->get(route('ul-monitoring.index', ['expiring' => '1']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.expiring', '1')
                ->has('procurements.data', 2));
    }

    public function test_expiring_contract_notifications_are_scoped_deduplicated_and_point_to_ul_monitoring(): void
    {
        $bauBauUnit = TargetUnit::factory()->create(['name' => 'PLTD Bau Bau']);
        $erekeUnit = TargetUnit::factory()->create(['name' => 'PLTD Ereke']);
        $today = CarbonImmutable::today();

        $bauBauContract = Procurement::factory()->create([
            'target_unit_id' => $bauBauUnit->id,
            'number' => 'KDD100.SPK/612/UPKD/2026',
            'name' => 'Pemeliharaan PLTD Bau Bau',
            'execution_approval_state' => PlanningApprovalState::Disetujui,
            'finance_submitted_at' => now(),
            'execution_start_date' => $today,
            'execution_duration_days' => 6,
        ]);

        Procurement::factory()->create([
            'target_unit_id' => $erekeUnit->id,
            'number' => 'KDD101.SPK/612/UPKD/2026',
            'name' => 'Pemeliharaan PLTD Ereke',
            'execution_approval_state' => PlanningApprovalState::Disetujui,
            'finance_submitted_at' => now(),
            'execution_start_date' => $today,
            'execution_duration_days' => 4,
        ]);

        $managerUl = User::factory()->managerUl(UlGroup::BauBau)->create();
        $tlBauBau = User::factory()->pemantauUl(UlGroup::BauBau, [$bauBauUnit->id])->create();
        $inactiveTl = User::factory()->pemantauUl(UlGroup::BauBau, [$bauBauUnit->id])->create(['is_active' => false]);
        $pengusulUl = User::factory()->pengusulUl($managerUl)->create();
        $regularUser = User::factory()->role(UserRole::Pengusul)->create();

        // Trigger via notification feed for Manager UL (covers both units).
        $feed = $this->actingAs($managerUl)
            ->getJson(route('notifications.feed'))
            ->assertOk()
            ->json();

        $this->assertSame(2, $feed['total']);
        $this->assertStringContainsString('/pantau-ul', $feed['items'][0]['url']);
        $this->assertStringNotContainsString('/procurements/', $feed['items'][0]['url']);

        // Repeated feed poll does NOT duplicate notifications.
        $this->actingAs($managerUl)->getJson(route('notifications.feed'))->assertOk();
        $this->assertSame(2, $managerUl->notifications()->where('type', ContractExpiringNotification::class)->count());

        // Trigger via Artisan command notifies active TL Bau Bau only for PLTD Bau Bau.
        $this->artisan('contracts:notify-ul-expiring')->assertSuccessful();

        $this->assertSame(1, $tlBauBau->notifications()->where('type', ContractExpiringNotification::class)->count());
        $this->assertSame(0, $inactiveTl->notifications()->count());
        $this->assertSame(0, $pengusulUl->notifications()->count());
        $this->assertSame(0, $regularUser->notifications()->count());

        // Manager UL still has exactly 2 (deduplicated after command ran).
        $this->assertSame(2, $managerUl->notifications()->where('type', ContractExpiringNotification::class)->count());

        // Extending/changing the end date inside the warning window re-notifies for the new end date.
        $bauBauContract->forceFill(['execution_duration_days' => 11])->save();
        $this->artisan('contracts:notify-ul-expiring')->assertSuccessful();

        $this->assertSame(2, $tlBauBau->notifications()->where('type', ContractExpiringNotification::class)->count());
    }
}
