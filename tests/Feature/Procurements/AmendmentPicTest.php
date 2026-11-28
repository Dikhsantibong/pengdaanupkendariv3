<?php

namespace Tests\Feature\Procurements;

use App\Enums\ActivityType;
use App\Enums\AmendmentState;
use App\Enums\PlanningApprovalState;
use App\Models\ContractNumberFormat;
use App\Models\Procurement;
use App\Models\ProcurementAmendment;
use App\Models\User;
use App\Models\WorkDirector;
use App\Notifications\ProcurementMilestone;
use App\Support\ContractRequestQueue;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * TL Pengadaan appoints the PIC Pelaksana who carries an amendment on at
 * Laksdan; without one, the job's own PIC Pelaksana carries it on.
 */
class AmendmentPicTest extends TestCase
{
    use RefreshDatabase;

    protected User $proposer;

    protected User $procurementLead;

    protected User $executor;

    protected User $otherPic;

    protected Procurement $procurement;

    protected ProcurementAmendment $amendment;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(MasterDataSeeder::class);

        $division = WorkDirector::query()->firstOrFail();
        $this->proposer = User::factory()->proposer($division)->create();
        $this->procurementLead = User::factory()->teamLeaderPengadaan()->create();
        $this->executor = User::factory()->executor()->create(['name' => 'PIC Lama']);
        $this->otherPic = User::factory()->executor()->create(['name' => 'PIC Amandemen']);

        $this->procurement = Procurement::factory()->create([
            'work_director_id' => $division->id,
            'contract_number_format_id' => ContractNumberFormat::query()->where('code', 'PJ')->value('id'),
            'planning_approval_state' => PlanningApprovalState::Disetujui,
            'executor_id' => $this->executor->id,
        ]);
        $this->procurement->forceFill(['created_by' => $this->proposer->id])->save();

        // An amendment agreed by the TL and the Asman, waiting on Laksdan.
        $this->amendment = $this->procurement->amendments()->forceCreate([
            'sequence' => 1,
            'state' => AmendmentState::MenungguTlPengadaan,
            'created_by' => $this->proposer->id,
            'number' => 'KDD001.Amd/612/UPKD/2026',
            'amendment_date' => '2026-11-20',
        ]);
    }

    public function test_without_an_appointed_pic_the_job_pic_carries_it_on_as_before(): void
    {
        $this->actingAs($this->executor)
            ->get(route('procurements.show', $this->procurement))
            ->assertInertia(fn (Assert $page) => $page
                ->where('amendments.0.can.issue', true)
                ->where('amendments.0.can.assign_pic', false)
                ->where('amendments.0.pic.name', 'PIC Lama')
                ->where('amendments.0.pic.appointed', false)
                ->where('amendmentPicOptions', []));

        $this->assertTrue(ContractRequestQueue::amendmentsAwaiting($this->executor)->whereKey($this->amendment->id)->exists());
        $this->assertFalse(ContractRequestQueue::amendmentsAwaiting($this->otherPic)->exists());
    }

    public function test_tl_pengadaan_appoints_a_pic_who_then_carries_the_amendment_on(): void
    {
        Notification::fake();

        // TL Pengadaan may appoint, from the PIC Pelaksana candidates.
        $this->actingAs($this->procurementLead)
            ->get(route('procurements.show', $this->procurement))
            ->assertInertia(fn (Assert $page) => $page
                ->where('amendments.0.can.assign_pic', true)
                ->where('amendmentPicOptions', fn ($options): bool => collect($options)->pluck('value')->contains($this->otherPic->id)));

        // Neither the job's PIC nor the proposer may.
        foreach ([$this->executor, $this->proposer] as $user) {
            $this->actingAs($user)
                ->put(route('procurements.amendments.pic', [$this->procurement, $this->amendment]), ['pic_id' => $this->otherPic->id])
                ->assertForbidden();
        }

        // Only a PIC Pelaksana candidate can be appointed.
        $this->actingAs($this->procurementLead)
            ->put(route('procurements.amendments.pic', [$this->procurement, $this->amendment]), ['pic_id' => $this->proposer->id])
            ->assertSessionHasErrors('pic_id');

        $this->actingAs($this->procurementLead)
            ->put(route('procurements.amendments.pic', [$this->procurement, $this->amendment]), ['pic_id' => $this->otherPic->id])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->amendment->refresh();
        $this->assertSame($this->otherPic->id, $this->amendment->pic_id);
        $this->assertSame($this->procurementLead->id, $this->amendment->pic_assigned_by);
        $this->assertNotNull($this->amendment->pic_assigned_at);
        Notification::assertSentTo($this->otherPic, ProcurementMilestone::class);
        $this->assertTrue($this->procurement->activities()->where('type', ActivityType::PicDitunjuk->value)->where('description', 'like', '%PIC Amandemen%Amandemen I%')->exists());

        // The appointed PIC opens the job, finds the amendment waiting and issues it.
        $this->actingAs($this->otherPic)
            ->get(route('procurements.show', $this->procurement))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('amendments.0.can.issue', true)
                ->where('amendments.0.pic.name', 'PIC Amandemen')
                ->where('amendments.0.pic.appointed', true));
        $this->assertTrue(ContractRequestQueue::amendmentsAwaiting($this->otherPic)->whereKey($this->amendment->id)->exists());

        // The job's own PIC no longer carries this one on.
        $this->assertFalse(ContractRequestQueue::amendmentsAwaiting($this->executor)->exists());
        $this->actingAs($this->executor)
            ->post(route('procurements.amendments.upload', [$this->procurement, $this->amendment]), [
                'kind' => 'dokumen_tervalidasi',
                'file' => UploadedFile::fake()->create('final.pdf', 40, 'application/pdf'),
            ])
            ->assertForbidden();

        $this->actingAs($this->otherPic)
            ->post(route('procurements.amendments.upload', [$this->procurement, $this->amendment]), [
                'kind' => 'dokumen_tervalidasi',
                'file' => UploadedFile::fake()->create('final.pdf', 40, 'application/pdf'),
            ])
            ->assertSessionHasNoErrors();

        // TL Pengadaan still may work on it too.
        $this->actingAs($this->procurementLead)
            ->get(route('procurements.show', $this->procurement))
            ->assertInertia(fn (Assert $page) => $page->where('amendments.0.can.issue', true));
    }

    public function test_clearing_the_pic_hands_it_back_and_an_issued_amendment_keeps_its_pic(): void
    {
        $this->actingAs($this->procurementLead)
            ->put(route('procurements.amendments.pic', [$this->procurement, $this->amendment]), ['pic_id' => $this->otherPic->id]);
        $this->actingAs($this->procurementLead)
            ->put(route('procurements.amendments.pic', [$this->procurement, $this->amendment]), ['pic_id' => null])
            ->assertSessionHasNoErrors();

        $this->assertNull($this->amendment->refresh()->pic_id);
        $this->assertTrue(ContractRequestQueue::amendmentsAwaiting($this->executor)->whereKey($this->amendment->id)->exists());

        // Once issued, the PIC is not changed any more.
        $this->amendment->forceFill(['state' => AmendmentState::Disetujui])->save();
        $this->actingAs($this->procurementLead)
            ->put(route('procurements.amendments.pic', [$this->procurement, $this->amendment]), ['pic_id' => $this->otherPic->id])
            ->assertForbidden();
    }
}
