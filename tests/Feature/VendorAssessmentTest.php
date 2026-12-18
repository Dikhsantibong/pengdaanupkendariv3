<?php

namespace Tests\Feature;

use App\Models\AssessmentAspect;
use App\Models\AssessmentForm;
use App\Models\Procurement;
use App\Models\User;
use App\Models\VendorAssessment;
use App\Services\VendorAssessmentRenderer;
use App\Services\VendorAssessmentService;
use Database\Seeders\VendorAssessmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Formulir Penilaian Kinerja Penyedia Barang dan Jasa: five assessor sheets
 * over nine aspects, and a master recap averaging each aspect.
 */
class VendorAssessmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_official_aspects_and_sheets_are_seeded(): void
    {
        $this->seed(VendorAssessmentSeeder::class);

        $this->assertSame([
            'ASPEK INTEGRITAS',
            'ASPEK KERJA SAMA',
            'ASPEK MUTU',
            'ASPEK WAKTU',
            'ASPEK HARGA',
            'ASPEK MANAJEMEN K3',
            'ASPEK LINGKUNGAN',
            'ASPEK KEAMANAN',
            'ASPEK MANAJEMEN ENERGI',
        ], AssessmentAspect::query()->ordered()->pluck('name')->all());

        $this->assertSame([
            'Pengadaan',
            'ICC & Gudang',
            'Direksi Pekerjaan',
            'Lingkungan',
            'K3 & Keamanan',
        ], AssessmentForm::query()->ordered()->pluck('name')->all());

        $k3 = AssessmentForm::query()->where('code', 'k3-keamanan')->firstOrFail();

        $this->assertSame(
            ['manajemen-k3', 'keamanan'],
            $k3->aspects->pluck('code')->all(),
        );
        $this->assertSame('TL K3 DAN KEAMANAN', $k3->assessor_title);
    }

    public function test_only_an_administrator_reaches_the_feature(): void
    {
        $this->seed(VendorAssessmentSeeder::class);

        foreach ([
            User::factory()->teamLeader()->create(),
            User::factory()->planner()->create(),
            User::factory()->executor()->create(),
        ] as $user) {
            $this->actingAs($user)
                ->get(route('vendor-assessments.index'))
                ->assertForbidden();
        }

        $this->actingAs(User::factory()->administrator()->create())
            ->get(route('vendor-assessments.index'))
            ->assertOk();
    }

    public function test_creating_an_assessment_lays_out_every_sheet(): void
    {
        $this->seed(VendorAssessmentSeeder::class);

        $administrator = User::factory()->administrator()->create();
        $procurement = Procurement::factory()->create(['name' => 'Pengadaan Jasa Angkut BBM']);

        $this->actingAs($administrator)
            ->post(route('vendor-assessments.store'), [
                'procurement_id' => $procurement->id,
                'project' => 'Pengadaan Jasa Angkut BBM',
                'po_number' => 'EKDDAK',
                'po_date' => '2026-02-24',
                'vendor_name' => 'PT. Surveyor Indonesia',
                'has_penalty' => false,
                'form_number' => 'SMT-FM-DAN-02.02',
                'revision_number' => '03',
                'form_date' => '2026-06-10',
                'place' => 'Kendari',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $assessment = VendorAssessment::query()->firstOrFail();

        // One empty row per sheet-and-aspect pairing: 5 + 6 + 2 + 1 + 2.
        $this->assertSame(16, $assessment->scores()->count());
        $this->assertSame(0, $assessment->scores()->whereNotNull('level')->count());
        $this->assertSame($administrator->id, $assessment->created_by);
    }

    public function test_an_aspect_is_averaged_across_the_sheets_that_score_it(): void
    {
        [$assessment, $administrator] = $this->openAssessment();

        $k3Aspect = AssessmentAspect::query()->where('code', 'manajemen-k3')->firstOrFail();

        // Manajemen K3 sits on both the ICC and the K3 sheet.
        $this->scoreSheet($assessment, $administrator, 'icc-gudang', [$k3Aspect->id => 4]);
        $this->scoreSheet($assessment, $administrator, 'k3-keamanan', [$k3Aspect->id => 3]);

        $assessment->load('scores');

        $this->assertSame(3.5, $assessment->averageFor($k3Aspect->id));
    }

    public function test_the_list_tells_a_fully_scored_assessment_apart(): void
    {
        [$complete, $administrator] = $this->openAssessment();
        $partial = app(VendorAssessmentService::class)->create([
            'project' => 'Pengadaan Pompa',
            'vendor_name' => 'CV. Lain',
            'form_number' => 'SMT-FM-DAN-02.02',
            'revision_number' => '03',
            'form_date' => '2026-06-10',
            'place' => 'Kendari',
        ], $administrator);

        // Every sheet of one assessment scored, the other only one aspect.
        foreach (AssessmentForm::query()->with('aspects')->get() as $form) {
            $this->scoreSheet($complete, $administrator, $form->code, $form->aspects->mapWithKeys(fn (AssessmentAspect $aspect): array => [$aspect->id => 4])->all());
        }
        $this->scoreSheet($partial, $administrator, 'pengadaan', [AssessmentAspect::query()->where('code', 'integritas')->value('id') => 4]);

        // Each vendor's folder counts its fully scored assessments.
        $this->actingAs($administrator)
            ->get(route('vendor-assessments.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('vendors.data', function ($rows): bool {
                    $byName = collect($rows)->keyBy('name');

                    return $byName['PT. Surveyor Indonesia']['complete_count'] === 1
                        && $byName['PT. Surveyor Indonesia']['assessment_count'] === 1
                        && $byName['CV. Lain']['complete_count'] === 0;
                }));

        // ... and the folder's page tells each assessment apart.
        $this->actingAs($administrator)
            ->get(route('vendor-assessments.vendor', ['nama' => 'CV. Lain']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('assessments.0.id', $partial->id)
                ->where('assessments.0.scored', 1)
                ->where('assessments.0.total', 16));

        $this->actingAs($administrator)
            ->get(route('vendor-assessments.vendor', ['nama' => 'PT. Surveyor Indonesia']))
            ->assertInertia(fn ($page) => $page
                ->where('assessments.0.id', $complete->id)
                ->where('assessments.0.scored', 16)
                ->where('assessments.0.total', 16));
    }

    public function test_assessments_are_filed_in_one_folder_per_vendor(): void
    {
        [$first, $administrator] = $this->openAssessment();
        $service = app(VendorAssessmentService::class);
        $header = ['form_number' => 'SMT-FM-DAN-02.02', 'revision_number' => '03', 'form_date' => '2026-06-10', 'place' => 'Kendari'];

        // The same vendor spelled differently is one folder.
        $this->travel(1)->minute();
        $second = $service->create([...$header, 'project' => 'Pengadaan Pompa', 'vendor_name' => ' pt. surveyor indonesia '], $administrator);
        $service->create([...$header, 'project' => 'Pengadaan Trafo', 'vendor_name' => 'CV. Lain'], $administrator);

        $this->actingAs($administrator)
            ->get(route('vendor-assessments.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('vendor-assessments/index')
                ->has('vendors.data', 2)
                ->where('vendors.data', fn ($rows) => collect($rows)->pluck('assessment_count', 'name')->sortKeys()->all() === [
                    'CV. Lain' => 1,
                    'PT. Surveyor Indonesia' => 2,
                ]));

        // A search keeps the folders holding a matching assessment.
        $this->actingAs($administrator)
            ->get(route('vendor-assessments.index', ['search' => 'Trafo']))
            ->assertInertia(fn ($page) => $page
                ->has('vendors.data', 1)
                ->where('vendors.data.0.name', 'CV. Lain'));

        // The folder opens every assessment of that vendor, newest first,
        // with the way back to the list.
        $this->actingAs($administrator)
            ->get(route('vendor-assessments.vendor', ['nama' => 'PT. Surveyor Indonesia', 'search' => 'pompa']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('vendor-assessments/vendor')
                ->where('vendor.name', 'PT. Surveyor Indonesia')
                ->where('assessments', fn ($rows) => collect($rows)->pluck('id')->all() === [$second->id, $first->id])
                ->where('back.search', 'pompa'));
    }

    public function test_an_unknown_vendor_folder_is_not_found(): void
    {
        [, $administrator] = $this->openAssessment();

        $this->actingAs($administrator)
            ->get(route('vendor-assessments.vendor', ['nama' => 'PT Tidak Ada']))
            ->assertNotFound();

        $this->actingAs($administrator)
            ->get(route('vendor-assessments.vendor'))
            ->assertNotFound();

        $this->actingAs(User::factory()->planner()->create())
            ->get(route('vendor-assessments.vendor', ['nama' => 'PT. Surveyor Indonesia']))
            ->assertForbidden();
    }

    public function test_an_unscored_sheet_does_not_drag_the_average_down(): void
    {
        [$assessment, $administrator] = $this->openAssessment();

        $aspect = AssessmentAspect::query()->where('code', 'keamanan')->firstOrFail();

        // Keamanan is on ICC and K3; only one of them scores it.
        $this->scoreSheet($assessment, $administrator, 'k3-keamanan', [$aspect->id => 5]);

        $assessment->load('scores');

        $this->assertSame(5.0, $assessment->averageFor($aspect->id));
    }

    public function test_an_aspect_nobody_scored_has_no_average(): void
    {
        [$assessment] = $this->openAssessment();

        $aspect = AssessmentAspect::query()->where('code', 'harga')->firstOrFail();

        $this->assertNull($assessment->averageFor($aspect->id));
    }

    public function test_a_level_outside_the_scale_is_rejected(): void
    {
        [$assessment, $administrator] = $this->openAssessment();

        $form = AssessmentForm::query()->where('code', 'pengadaan')->firstOrFail();
        $aspect = $form->aspects->first();

        $this->actingAs($administrator)
            ->put(route('vendor-assessments.scores.update', [$assessment, $form]), [
                'scores' => [['aspect_id' => $aspect->id, 'level' => 6]],
            ])
            ->assertSessionHasErrors('scores.0.level');

        $this->assertSame(0, $assessment->scores()->whereNotNull('level')->count());
    }

    public function test_clearing_a_level_also_clears_who_scored_it(): void
    {
        [$assessment, $administrator] = $this->openAssessment();

        $form = AssessmentForm::query()->where('code', 'lingkungan')->firstOrFail();
        $aspect = $form->aspects->firstOrFail();

        $this->scoreSheet($assessment, $administrator, 'lingkungan', [$aspect->id => 4]);

        $score = $assessment->scores()->where('assessment_aspect_id', $aspect->id)
            ->where('assessment_form_id', $form->id)->firstOrFail();

        $this->assertSame($administrator->id, $score->scored_by);

        $this->actingAs($administrator)
            ->put(route('vendor-assessments.scores.update', [$assessment, $form]), [
                'scores' => [['aspect_id' => $aspect->id, 'level' => null]],
            ])
            ->assertRedirect();

        $score->refresh();

        $this->assertNull($score->level);
        $this->assertNull($score->scored_by);
        $this->assertNull($score->scored_at);
    }

    public function test_the_assessor_name_is_remembered_on_the_sheet(): void
    {
        [$assessment, $administrator] = $this->openAssessment();

        $form = AssessmentForm::query()->where('code', 'direksi-pekerjaan')->firstOrFail();
        $aspect = $form->aspects->firstOrFail();

        // Taken from the sheet's own roster rather than written out here, so
        // editing the list of Asman does not break this test.
        $chosen = $form->assessor_options[1] ?? '';

        $this->actingAs($administrator)
            ->put(route('vendor-assessments.scores.update', [$assessment, $form]), [
                'assessor_name' => $chosen,
                'scores' => [['aspect_id' => $aspect->id, 'level' => 4]],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame($chosen, $form->refresh()->assessor_name);
    }

    public function test_the_direksi_sheet_offers_a_choice_of_asman(): void
    {
        $this->seed(VendorAssessmentSeeder::class);

        $direksi = AssessmentForm::query()->where('code', 'direksi-pekerjaan')->firstOrFail();

        // The Direksi sheet is the one signed by whichever Asman covers the
        // work, so it carries a roster instead of one fixed signatory.
        $this->assertGreaterThan(1, count((array) $direksi->assessor_options));

        foreach ((array) $direksi->assessor_options as $name) {
            $this->assertNotSame('', trim((string) $name));
        }

        // The other sheets belong to one function, so they name one signatory.
        $this->assertCount(
            1,
            (array) AssessmentForm::query()->where('code', 'lingkungan')->firstOrFail()->assessor_options,
        );
    }

    public function test_the_direksi_sheet_refuses_a_name_outside_the_list(): void
    {
        [$assessment, $administrator] = $this->openAssessment();

        $form = AssessmentForm::query()->where('code', 'direksi-pekerjaan')->firstOrFail();
        $aspect = $form->aspects->firstOrFail();

        $this->actingAs($administrator)
            ->put(route('vendor-assessments.scores.update', [$assessment, $form]), [
                'assessor_name' => 'ORANG LAIN',
                'scores' => [['aspect_id' => $aspect->id, 'level' => 4]],
            ])
            ->assertSessionHasErrors('assessor_name');

        $this->assertNull($form->refresh()->assessor_name);
    }

    public function test_a_sheet_without_a_list_still_takes_any_name(): void
    {
        [$assessment, $administrator] = $this->openAssessment();

        $form = AssessmentForm::query()->where('code', 'lingkungan')->firstOrFail();
        $aspect = $form->aspects->firstOrFail();

        // A sheet whose roster has been cleared takes a typed name instead.
        $form->update(['assessor_options' => null]);

        $this->actingAs($administrator)
            ->put(route('vendor-assessments.scores.update', [$assessment, $form]), [
                'assessor_name' => 'NAMA BARU',
                'scores' => [['aspect_id' => $aspect->id, 'level' => 4]],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('NAMA BARU', $form->refresh()->assessor_name);
    }

    public function test_the_letterhead_uses_the_sidebar_logo(): void
    {
        [$assessment] = $this->openAssessment();

        $html = app(VendorAssessmentRenderer::class)->html($assessment);

        // Embedded as a data URI so the PDF needs no network access, and
        // scaled down so the renderer never expands the full size asset.
        $this->assertStringContainsString('src="data:image/png;base64,', $html);

        $cached = glob(storage_path('app/private/cache/logo-print-*.png'));

        $this->assertNotEmpty($cached);

        $size = getimagesize($cached[0]);

        $this->assertNotFalse($size);
        $this->assertSame(420, $size[0]);
        // The wide lockup keeps its shape rather than being squared off.
        $this->assertLessThan(200, $size[1]);
    }

    public function test_the_detail_screen_carries_every_sheet_and_the_recap(): void
    {
        [$assessment, $administrator] = $this->openAssessment();

        $this->actingAs($administrator)
            ->get(route('vendor-assessments.show', $assessment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('vendor-assessments/show')
                ->has('forms', 5)
                ->has('recap.aspects', 9)
                ->where('recap.total', 16)
                ->where('recap.scored', 0)
                ->where('assessment.vendor_name', 'PT. Surveyor Indonesia')
            );
    }

    public function test_every_sheet_and_the_recap_render_to_pdf(): void
    {
        [$assessment, $administrator] = $this->openAssessment();

        $renderer = app(VendorAssessmentRenderer::class);

        $recap = $renderer->pdf($assessment);
        $this->assertStringStartsWith('%PDF-', $recap);

        foreach (AssessmentForm::query()->ordered()->get() as $form) {
            $this->assertStringStartsWith('%PDF-', $renderer->pdf($assessment, $form));
        }

        $this->actingAs($administrator)
            ->get(route('vendor-assessments.print', $assessment))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_the_akumulasi_is_rendered_as_a_performance_certificate(): void
    {
        [$assessment, $administrator] = $this->openAssessment();

        $assessment->update([
            'po_number' => 'KDD075.SPK/612/UPKD/2026',
            'po_date' => '2026-01-15',
            'bastp_date' => '2026-09-01',
        ]);

        // Integritas carries a 20% weight; a level of 4 weighs 4 × 20% = 0,8.
        $integritas = AssessmentAspect::query()->where('code', 'integritas')->firstOrFail();
        $this->assertSame(20, $integritas->weight);
        $this->scoreSheet($assessment, $administrator, 'pengadaan', [$integritas->id => 4]);

        $renderer = app(VendorAssessmentRenderer::class);
        $html = $renderer->html($assessment->refresh());

        // The certificate layout, not the plain internal form.
        $this->assertStringContainsString('LAPORAN KINERJA SUPPLIER', $html);
        $this->assertStringContainsString('diberikan kepada', $html);
        $this->assertStringContainsString('PT. Surveyor Indonesia', $html);
        $this->assertStringNotContainsString('FORMULIR', $html);

        // The contract details are woven into the narrative, and the form/VO
        // number is dropped.
        $this->assertStringContainsString('KDD075.SPK/612/UPKD/2026', $html);
        $this->assertStringNotContainsString('SMT-FM-DAN-02.02', $html);

        // The table: a Bobot column and the level, printed with a fixed
        // two decimal places. The weighted score column has been removed.
        $this->assertStringContainsString('Bobot', $html);
        $this->assertStringContainsString('20%', $html);
        $this->assertStringContainsString('4,00', $html);
        $this->assertStringNotContainsString('0,80', $html);
        $this->assertStringContainsString('Rata-Rata Level', $html);
        $this->assertStringNotContainsString('Total Nilai', $html);

        // Signed off by unit management, dated from the BASTP.
        $this->assertStringContainsString('Manajemen UP Kendari', $html);
        $this->assertStringNotContainsString('Kepala Divisi', $html);
        $this->assertStringContainsString('September 2026', $html);

        // Still a valid PDF.
        $this->assertStringStartsWith('%PDF-', $renderer->pdf($assessment->refresh()));
    }

    public function test_every_certificate_of_a_year_is_shared_as_one_signed_pdf(): void
    {
        [$first, $administrator] = $this->openAssessment();

        $second = app(VendorAssessmentService::class)->create([
            'project' => 'Pengadaan Pompa',
            'vendor_name' => 'CV. Abadi',
            'form_number' => 'SMT-FM-DAN-02.02',
            'revision_number' => '03',
            'form_date' => '2026-06-10',
            'place' => 'Kendari',
        ], $administrator);

        $first->forceFill(['created_at' => '2026-03-01 08:00:00'])->save();
        $second->forceFill(['created_at' => '2026-11-01 08:00:00'])->save();

        // Another year is kept apart.
        $older = app(VendorAssessmentService::class)->create([
            'project' => 'Pengadaan Lama',
            'vendor_name' => 'PT. Lama',
            'form_number' => 'SMT-FM-DAN-02.02',
            'revision_number' => '03',
            'form_date' => '2025-06-10',
            'place' => 'Kendari',
        ], $administrator);
        $older->forceFill(['created_at' => '2025-05-01 08:00:00'])->save();

        $this->actingAs($administrator)
            ->get(route('vendor-assessments.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('certificateYears', 2)
            );

        $years = collect($this->actingAs($administrator)
            ->get(route('vendor-assessments.index'))
            ->viewData('page')['props']['certificateYears'])->keyBy('year');

        $this->assertSame(2, $years[2026]['count']);
        $this->assertSame(1, $years[2025]['count']);

        // The signed link opens without logging in, every certificate of the
        // year in one PDF.
        auth()->logout();

        $this->get($years[2026]['url'])
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="sertifikat-penilaian-kinerja-2026.pdf"');

        $html = (new class extends VendorAssessmentRenderer
        {
            public function contentFor(VendorAssessment $assessment): string
            {
                return $this->certificateContent($assessment);
            }
        })->contentFor($second);
        $this->assertStringContainsString('CV. Abadi', $html);

        // Tampered or unsigned links are refused, as is a year with none.
        $this->get(route('vendor-assessments.download-yearly-certificates', ['year' => 2026]))
            ->assertForbidden();
        $this->get(URL::signedRoute('vendor-assessments.download-yearly-certificates', ['year' => 2019]))
            ->assertNotFound();
    }

    public function test_the_yearly_certificates_render_one_page_each(): void
    {
        [$assessment] = $this->openAssessment();

        $pdf = app(VendorAssessmentRenderer::class)->certificatesPdf([$assessment, $assessment->replicate()->setRelations([])]);

        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertSame(2, preg_match_all('/\/Type\s*\/Page[^s]/', $pdf));
    }

    public function test_the_yearly_certificates_can_be_limited_to_the_complete_ones(): void
    {
        [$complete, $administrator] = $this->openAssessment();

        $pending = app(VendorAssessmentService::class)->create([
            'project' => 'Pengadaan Pompa',
            'vendor_name' => 'CV. Abadi',
            'form_number' => 'SMT-FM-DAN-02.02',
            'revision_number' => '03',
            'form_date' => '2026-06-10',
            'place' => 'Kendari',
        ], $administrator);

        // Every aspect of every sheet scored on the first one only.
        $complete->scores()->update(['level' => 4]);
        $pending->scores()->limit(1)->update(['level' => 3]);

        foreach ([$complete, $pending] as $assessment) {
            $assessment->forceFill(['created_at' => '2026-03-01 08:00:00'])->save();
        }

        $this->assertSame([$complete->id], VendorAssessment::query()->complete()->pluck('id')->all());

        $years = collect($this->actingAs($administrator)
            ->get(route('vendor-assessments.index'))
            ->viewData('page')['props']['certificateYears'])->keyBy('year');

        $this->assertSame(2, $years[2026]['count']);
        $this->assertSame(1, $years[2026]['complete_count']);
        $this->assertStringContainsString('lengkap=1', $years[2026]['complete_url']);

        auth()->logout();

        $this->get($years[2026]['complete_url'])
            ->assertOk()
            ->assertHeader('Content-Disposition', 'inline; filename="sertifikat-penilaian-kinerja-2026-lengkap.pdf"');

        $this->get($years[2026]['url'])
            ->assertOk()
            ->assertHeader('Content-Disposition', 'inline; filename="sertifikat-penilaian-kinerja-2026.pdf"');

        // A year with nothing complete yet has nothing to download.
        $complete->scores()->limit(1)->update(['level' => null]);

        $this->get($years[2026]['complete_url'])->assertNotFound();
    }

    public function test_the_printable_sheet_shows_the_official_heading_and_levels(): void
    {
        [$assessment, $administrator] = $this->openAssessment();

        $form = AssessmentForm::query()->where('code', 'k3-keamanan')->firstOrFail();
        $aspect = AssessmentAspect::query()->where('code', 'manajemen-k3')->firstOrFail();

        $this->scoreSheet($assessment, $administrator, 'k3-keamanan', [$aspect->id => 3]);

        $html = app(VendorAssessmentRenderer::class)->html($assessment->refresh(), $form);

        foreach ([
            'PENILAIAN KINERJA',
            'PENYEDIA BARANG DAN JASA',
            'SMT-FM-DAN-02.02',
            'PT. Surveyor Indonesia',
            'ASPEK MANAJEMEN K3',
            'Alat Perlindungan Diri (APD)',
            'TL K3 DAN KEAMANAN',
        ] as $needle) {
            $this->assertStringContainsString($needle, $html, "[{$needle}] tidak ada pada lembar cetak.");
        }
    }

    public function test_an_aspect_added_to_a_sheet_later_appears_on_open_assessments(): void
    {
        [$assessment, $administrator] = $this->openAssessment();

        $form = AssessmentForm::query()->where('code', 'lingkungan')->firstOrFail();
        $extra = AssessmentAspect::query()->where('code', 'mutu')->firstOrFail();

        $form->aspects()->attach($extra->id, ['sort_order' => 9]);

        $this->actingAs($administrator)
            ->get(route('vendor-assessments.show', $assessment))
            ->assertOk();

        $this->assertTrue(
            $assessment->scores()
                ->where('assessment_form_id', $form->id)
                ->where('assessment_aspect_id', $extra->id)
                ->exists(),
        );
    }

    /**
     * Open an assessment with every sheet laid out and nothing scored.
     *
     * @return array{0: VendorAssessment, 1: User}
     */
    protected function openAssessment(): array
    {
        $this->seed(VendorAssessmentSeeder::class);

        $administrator = User::factory()->administrator()->create();

        $assessment = app(VendorAssessmentService::class)->create([
            'project' => 'Pengadaan Jasa Angkut BBM',
            'vendor_name' => 'PT. Surveyor Indonesia',
            'form_number' => 'SMT-FM-DAN-02.02',
            'revision_number' => '03',
            'form_date' => '2026-06-10',
            'place' => 'Kendari',
        ], $administrator);

        return [$assessment, $administrator];
    }

    /**
     * Post levels to one sheet.
     *
     * @param  array<int, int|null>  $levels  Aspect id to level.
     */
    protected function scoreSheet(
        VendorAssessment $assessment,
        User $user,
        string $formCode,
        array $levels,
    ): void {
        $form = AssessmentForm::query()->where('code', $formCode)->firstOrFail();

        $scores = [];

        foreach ($levels as $aspectId => $level) {
            $scores[] = ['aspect_id' => $aspectId, 'level' => $level];
        }

        $this->actingAs($user)
            ->put(route('vendor-assessments.scores.update', [$assessment, $form]), [
                'scores' => $scores,
            ])
            ->assertRedirect();
    }
}
