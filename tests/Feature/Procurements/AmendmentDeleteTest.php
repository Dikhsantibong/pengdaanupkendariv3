<?php

namespace Tests\Feature\Procurements;

use App\Enums\AmendmentState;
use App\Enums\PlanningApprovalState;
use App\Enums\UserRole;
use App\Models\ContractNumberFormat;
use App\Models\DocumentType;
use App\Models\Procurement;
use App\Models\ProcurementAmendment;
use App\Models\ProcurementDocument;
use App\Models\User;
use App\Models\WorkDirector;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * An amendment not issued yet can be deleted, with its papers and draft
 * documents, by whoever requested it, TL Pengadaan or the administrator.
 * An issued one is part of the contract and stays.
 */
class AmendmentDeleteTest extends TestCase
{
    use RefreshDatabase;

    protected User $proposer;

    protected User $executor;

    protected Procurement $procurement;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(MasterDataSeeder::class);

        $division = WorkDirector::query()->firstOrFail();
        $this->proposer = User::factory()->proposer($division)->create();
        $this->executor = User::factory()->executor()->create();

        $this->procurement = Procurement::factory()->create([
            'work_director_id' => $division->id,
            'contract_number_format_id' => ContractNumberFormat::query()->where('code', 'PJ')->value('id'),
            'planning_approval_state' => PlanningApprovalState::Disetujui,
            'executor_id' => $this->executor->id,
        ]);
        $this->procurement->forceFill(['created_by' => $this->proposer->id])->save();
    }

    public function test_the_requester_deletes_a_draft_with_its_papers_and_draft_document(): void
    {
        $amendment = $this->amendment(AmendmentState::Draft);

        $this->actingAs($this->proposer)
            ->post(route('procurements.amendments.upload', [$this->procurement, $amendment]), [
                'kind' => 'nota_dinas',
                'file' => UploadedFile::fake()->create('nodis.pdf', 40, 'application/pdf'),
            ])
            ->assertSessionHasNoErrors();
        $paper = $amendment->files()->firstOrFail();
        Storage::disk('local')->assertExists($paper->path);

        // A draft document drawn for it, with a signed scan filed on it.
        $document = $this->procurement->documents()->create([
            'document_type_id' => DocumentType::query()->value('id'),
            'title' => 'Draf Amandemen I',
            'file_name' => 'amandemen.html',
            'template_version' => 1,
            'rendered_body' => '<p>Draf</p>',
            'generated_by' => $this->executor->id,
            'generated_at' => now(),
        ]);
        $document->forceFill(['procurement_amendment_id' => $amendment->id])->save();
        $amendment->forceFill(['procurement_document_id' => $document->id])->save();
        Storage::disk('local')->put('signed/amandemen-ttd.pdf', 'pdf');
        $document->signedUploads()->create(['path' => 'signed/amandemen-ttd.pdf', 'file_name' => 'ttd.pdf', 'mime' => 'application/pdf', 'size' => 3, 'uploaded_by' => $this->executor->id]);

        $this->actingAs($this->proposer)
            ->get(route('procurements.show', $this->procurement))
            ->assertInertia(fn (Assert $page) => $page->where('amendments.0.can.delete', true));

        // Someone else cannot.
        $this->actingAs($this->executor)
            ->delete(route('procurements.amendments.destroy', [$this->procurement, $amendment]))
            ->assertForbidden();

        $this->actingAs($this->proposer)
            ->delete(route('procurements.amendments.destroy', [$this->procurement, $amendment]))
            ->assertRedirect();

        $this->assertModelMissing($amendment);
        $this->assertModelMissing($document);
        $this->assertSame(0, ProcurementDocument::query()->where('procurement_amendment_id', $amendment->id)->count());
        Storage::disk('local')->assertMissing($paper->path);
        Storage::disk('local')->assertMissing('signed/amandemen-ttd.pdf');
        $this->assertTrue($this->procurement->activities()->where('description', 'like', '%Amandemen I yang belum terbit dihapus%')->exists());
    }

    public function test_tl_pengadaan_or_the_admin_deletes_one_waiting_but_never_an_issued_one(): void
    {
        $waiting = $this->amendment(AmendmentState::MenungguTlPengadaan);

        $this->actingAs(User::factory()->teamLeaderPengadaan()->create())
            ->delete(route('procurements.amendments.destroy', [$this->procurement, $waiting]))
            ->assertRedirect();
        $this->assertModelMissing($waiting);

        $issued = $this->amendment(AmendmentState::Disetujui, 2);
        $admin = User::factory()->role(UserRole::Administrator)->create();

        $this->actingAs($admin)
            ->get(route('procurements.show', $this->procurement))
            ->assertInertia(fn (Assert $page) => $page->where('amendments.0.can.delete', false));

        foreach ([$admin, $this->proposer] as $user) {
            $this->actingAs($user)
                ->delete(route('procurements.amendments.destroy', [$this->procurement, $issued]))
                ->assertForbidden();
        }

        $this->assertModelExists($issued);
    }

    /**
     * An amendment of the procurement in the given state.
     */
    protected function amendment(AmendmentState $state, int $sequence = 1): ProcurementAmendment
    {
        return $this->procurement->amendments()->forceCreate([
            'sequence' => $sequence,
            'state' => $state,
            'created_by' => $this->proposer->id,
        ]);
    }
}
