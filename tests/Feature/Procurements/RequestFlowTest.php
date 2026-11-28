<?php

namespace Tests\Feature\Procurements;

use App\Enums\AmendmentState;
use App\Enums\DeliveryOrderState;
use App\Enums\PlanningApprovalState;
use App\Models\ContractNumberFormat;
use App\Models\ContractType;
use App\Models\Procurement;
use App\Models\ProcurementAmendment;
use App\Models\ProcurementDeliveryOrder;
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
 * DO and amendment run the same way past the Asman: TL ICC appoints the PIC
 * Perencana who writes and files the Nota Dinas (Rendan); TL Pengadaan
 * appoints the PIC Pelaksana who fills it in (Laksdan) and submits it to TL
 * Pengadaan, who issues it or hands it back.
 */
class RequestFlowTest extends TestCase
{
    use RefreshDatabase;

    protected User $proposer;

    protected User $planner;

    protected User $executor;

    protected User $iccLead;

    protected User $procurementLead;

    protected Procurement $procurement;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Notification::fake();
        $this->seed(MasterDataSeeder::class);

        $division = WorkDirector::query()->firstOrFail();
        $this->proposer = User::factory()->proposer($division)->create();
        $this->planner = User::factory()->planner()->create(['name' => 'Perencana Pengadaan']);
        $this->executor = User::factory()->executor()->create(['name' => 'Pelaksana Pengadaan']);
        $this->iccLead = User::factory()->teamLeaderIcc()->create();
        $this->procurementLead = User::factory()->teamLeaderPengadaan()->create();

        $this->procurement = Procurement::factory()->create([
            'work_director_id' => $division->id,
            'contract_number_format_id' => ContractNumberFormat::query()->where('code', 'PJ')->value('id'),
            'contract_type_id' => ContractType::query()->where('code', 'khs')->value('id'),
            'planning_approval_state' => PlanningApprovalState::Disetujui,
            'planner_id' => $this->planner->id,
            'executor_id' => $this->executor->id,
        ]);
        $this->procurement->forceFill(['created_by' => $this->proposer->id])->save();
    }

    public function test_tl_icc_appoints_the_rendan_pic_of_an_amendment_who_then_forwards_it(): void
    {
        $amendment = $this->amendment(AmendmentState::DiRendan);
        $appointed = User::factory()->planner()->create(['name' => 'Perencana Ditunjuk']);

        // Without an appointment, the job's PIC Perencana writes it.
        $this->assertTrue(ContractRequestQueue::amendmentsAwaiting($this->planner)->whereKey($amendment->id)->exists());
        $this->actingAs($this->planner)
            ->get(route('procurements.show', $this->procurement))
            ->assertInertia(fn (Assert $page) => $page
                ->where('amendments.0.can.forward', true)
                ->where('amendments.0.rendan_pic.name', 'Perencana Pengadaan')
                ->where('amendments.0.rendan_pic.appointed', false));

        // Only TL ICC appoints, and only a PIC Perencana candidate.
        $this->actingAs($this->procurementLead)
            ->put(route('procurements.amendments.rendan-pic', [$this->procurement, $amendment]), ['pic_id' => $appointed->id])
            ->assertForbidden();
        $this->actingAs($this->iccLead)
            ->put(route('procurements.amendments.rendan-pic', [$this->procurement, $amendment]), ['pic_id' => $this->executor->id])
            ->assertSessionHasErrors('pic_id');
        $this->actingAs($this->iccLead)
            ->put(route('procurements.amendments.rendan-pic', [$this->procurement, $amendment]), ['pic_id' => $appointed->id])
            ->assertSessionHasNoErrors();

        $this->assertSame($appointed->id, $amendment->refresh()->rendan_pic_id);
        Notification::assertSentTo($appointed, ProcurementMilestone::class);

        // The appointed PIC now writes it, in place of the job's.
        $this->assertFalse(ContractRequestQueue::amendmentsAwaiting($this->planner)->whereKey($amendment->id)->exists());
        $this->assertTrue(ContractRequestQueue::amendmentsAwaiting($appointed)->whereKey($amendment->id)->exists());
        $this->actingAs($this->planner)
            ->put(route('procurements.amendments.memo', [$this->procurement, $amendment]), ['rendan_memo_number' => 'X'])
            ->assertForbidden();

        $this->actingAs($appointed)
            ->put(route('procurements.amendments.memo', [$this->procurement, $amendment]), [
                'rendan_memo_number' => '0123/KLH/2026',
                'rendan_memo_date' => '2026-11-20',
            ])
            ->assertSessionHasNoErrors();
        $this->actingAs($appointed)
            ->post(route('procurements.amendments.upload', [$this->procurement, $amendment]), [
                'kind' => 'nota_dinas_rendan',
                'file' => UploadedFile::fake()->create('nodis.pdf', 30, 'application/pdf'),
            ])
            ->assertSessionHasNoErrors();
        $this->actingAs($appointed)
            ->post(route('procurements.amendments.forward', [$this->procurement, $amendment]))
            ->assertSessionHasNoErrors();

        $amendment->refresh();
        $this->assertSame(AmendmentState::MenungguTlPengadaan, $amendment->state);
        $this->assertNotNull($amendment->number);
        $this->assertSame($appointed->id, $amendment->forwarded_by);
        // On to the job's PIC Pelaksana at Laksdan.
        Notification::assertSentTo($this->executor, ProcurementMilestone::class);
        $this->assertTrue(ContractRequestQueue::amendmentsAwaiting($this->executor)->whereKey($amendment->id)->exists());
    }

    public function test_tl_pengadaan_hands_an_amendment_back_to_laksdan_or_issues_it(): void
    {
        $amendment = $this->amendment(AmendmentState::MenungguTerbit, [
            'number' => 'KDD001.Amd/612/UPKD/2026',
            'amendment_date' => '2026-11-20',
        ]);

        // Waiting on TL Pengadaan only, not on the PIC Pelaksana any more.
        $this->assertTrue(ContractRequestQueue::amendmentsAwaiting($this->procurementLead)->whereKey($amendment->id)->exists());
        $this->assertFalse(ContractRequestQueue::amendmentsAwaiting($this->executor)->exists());
        $this->actingAs($this->executor)
            ->post(route('procurements.amendments.return-issue', [$this->procurement, $amendment]), ['note' => 'X'])
            ->assertForbidden();

        // A note is asked for.
        $this->actingAs($this->procurementLead)
            ->post(route('procurements.amendments.return-issue', [$this->procurement, $amendment]), ['note' => ''])
            ->assertSessionHasErrors('note');

        $this->actingAs($this->procurementLead)
            ->post(route('procurements.amendments.return-issue', [$this->procurement, $amendment]), ['note' => 'Pasal 8 salah ketik.'])
            ->assertSessionHasNoErrors();

        $amendment->refresh();
        $this->assertSame(AmendmentState::MenungguTlPengadaan, $amendment->state);
        $this->assertSame('Pasal 8 salah ketik.', $amendment->issue_return_note);
        Notification::assertSentTo($this->executor, ProcurementMilestone::class);

        $this->actingAs($this->executor)
            ->get(route('procurements.show', $this->procurement))
            ->assertInertia(fn (Assert $page) => $page
                ->where('amendments.0.can.issue', true)
                ->where('amendments.0.issue_return_note', 'Pasal 8 salah ketik.'));
    }

    public function test_tl_pengadaan_appoints_the_laksdan_pic_of_a_do_and_its_rendan_pic_is_tl_iccs(): void
    {
        $order = $this->order(DeliveryOrderState::DiLaksdan);
        $appointed = User::factory()->executor()->create(['name' => 'Pelaksana Ditunjuk']);

        $this->actingAs($this->procurementLead)
            ->get(route('procurements.show', $this->procurement))
            ->assertInertia(fn (Assert $page) => $page
                ->where('deliveryOrders.orders.0.can.assign_pic', true)
                ->where('deliveryOrders.orders.0.can.assign_rendan_pic', false)
                ->where('deliveryOrders.orders.0.pic.name', 'Pelaksana Pengadaan'));

        // TL ICC appoints Rendan's PIC, not Laksdan's.
        $this->actingAs($this->iccLead)
            ->put(route('procurements.delivery-orders.pic', [$this->procurement, $order]), ['pic_id' => $appointed->id, 'rendan' => false])
            ->assertForbidden();
        // A PIC Pelaksana candidate only.
        $this->actingAs($this->procurementLead)
            ->put(route('procurements.delivery-orders.pic', [$this->procurement, $order]), ['pic_id' => $this->planner->id, 'rendan' => false])
            ->assertSessionHasErrors('pic_id');

        $this->actingAs($this->procurementLead)
            ->put(route('procurements.delivery-orders.pic', [$this->procurement, $order]), ['pic_id' => $appointed->id, 'rendan' => false])
            ->assertSessionHasNoErrors();
        $this->assertSame($appointed->id, $order->refresh()->pic_id);

        // The appointed PIC carries it on; the job's PIC does not.
        $this->assertTrue(ContractRequestQueue::deliveryOrdersAwaiting($appointed)->whereKey($order->id)->exists());
        $this->assertFalse(ContractRequestQueue::deliveryOrdersAwaiting($this->executor)->exists());
        $this->actingAs($this->executor)
            ->put(route('procurements.delivery-orders.issue-data', [$this->procurement, $order]), ['delivery_days' => 30, 'items' => []])
            ->assertForbidden();
        $this->actingAs($appointed)
            ->get(route('procurements.show', $this->procurement))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('deliveryOrders.orders.0.can.issue', true));

        // TL ICC appoints the Rendan PIC.
        $rendanPic = User::factory()->planner()->create();
        $this->actingAs($this->iccLead)
            ->put(route('procurements.delivery-orders.pic', [$this->procurement, $order]), ['pic_id' => $rendanPic->id, 'rendan' => true])
            ->assertSessionHasNoErrors();
        $this->assertSame($rendanPic->id, $order->refresh()->rendan_pic_id);
    }

    public function test_tl_pengadaan_hands_a_do_back_and_the_pic_submits_it_again(): void
    {
        $order = $this->order(DeliveryOrderState::MenungguTerbit);

        $this->assertTrue(ContractRequestQueue::deliveryOrdersAwaiting($this->procurementLead)->whereKey($order->id)->exists());
        $this->assertFalse(ContractRequestQueue::deliveryOrdersAwaiting($this->executor)->exists());

        $this->actingAs($this->procurementLead)
            ->post(route('procurements.delivery-orders.return-issue', [$this->procurement, $order]), ['note' => 'Tempat penyerahan salah.'])
            ->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame(DeliveryOrderState::DiLaksdan, $order->state);
        $this->assertSame('Tempat penyerahan salah.', $order->issue_return_note);
        Notification::assertSentTo($this->executor, ProcurementMilestone::class);
        $this->assertTrue(ContractRequestQueue::deliveryOrdersAwaiting($this->executor)->whereKey($order->id)->exists());
    }

    /**
     * An amendment of the job in the given state.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function amendment(AmendmentState $state, array $attributes = []): ProcurementAmendment
    {
        return $this->procurement->amendments()->forceCreate([
            'sequence' => 1,
            'state' => $state,
            'created_by' => $this->proposer->id,
            ...$attributes,
        ]);
    }

    /**
     * A DO of the job in the given state.
     */
    protected function order(DeliveryOrderState $state): ProcurementDeliveryOrder
    {
        return ProcurementDeliveryOrder::factory()->for($this->procurement)->create([
            'state' => $state,
            'created_by' => $this->proposer->id,
            'number' => 'D00001.DO/612/UPKD/2026',
        ]);
    }
}
