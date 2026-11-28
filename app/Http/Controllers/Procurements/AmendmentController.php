<?php

namespace App\Http\Controllers\Procurements;

use App\Enums\AmendmentFileKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Procurements\AssignAmendmentPicRequest;
use App\Http\Requests\Procurements\AssignRequestPlannerRequest;
use App\Http\Requests\Procurements\IssueAmendmentRequest;
use App\Http\Requests\Procurements\ReviewPlanningRequest;
use App\Http\Requests\Procurements\UpdateAmendmentRequest;
use App\Http\Requests\Procurements\UploadAmendmentFileRequest;
use App\Models\Procurement;
use App\Models\ProcurementAmendment;
use App\Models\ProcurementAmendmentFile;
use App\Models\User;
use App\Services\AmendmentService;
use App\Support\UploadedFileType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The Amandemen tab, run as a DO is: the proposer requests an amendment,
 * their TL and the division's Asman agree, Rendan writes and files its Nota
 * Dinas, Laksdan numbers, dates and fills in the changed articles and
 * submits it to TL Pengadaan, who issues it or hands it back.
 */
class AmendmentController extends Controller
{
    public function __construct(protected AmendmentService $amendments) {}

    /**
     * Start the next amendment.
     */
    public function store(Request $request, Procurement $procurement): RedirectResponse
    {
        $this->authorize('startAmendment', $procurement);

        $amendment = $this->amendments->start($procurement, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Amandemen {$amendment->roman()} dibuat. Lengkapi nota dinas usulan dan notulen, lalu ajukan."]);

        return back();
    }

    /**
     * Save the proposer's request: the Nota Dinas usulan and the Notulen date.
     */
    public function update(UpdateAmendmentRequest $request, Procurement $procurement, ProcurementAmendment $amendment): RedirectResponse
    {
        $this->belongs($procurement, $amendment);
        $this->authorize('updateAmendment', [$procurement, $amendment]);

        $this->amendments->update($amendment, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Permohonan amandemen tersimpan.']);

        return back();
    }

    /**
     * Laksdan saves the number, dates and changed articles, and generates the
     * draft document so it can be reviewed and signed before publishing.
     */
    public function saveIssue(IssueAmendmentRequest $request, Procurement $procurement, ProcurementAmendment $amendment): RedirectResponse
    {
        $this->belongs($procurement, $amendment);
        $this->authorize('issueAmendment', [$procurement, $amendment]);

        /** @var array<int, array{article: string, original_text: string, new_text: string}> $changes */
        $changes = $request->validated('changes', []);

        $this->amendments->update($amendment, $request->safe()->except('changes'), $changes);
        $amendment->refresh()->load('changedArticles');

        if (! blank($amendment->number) && $amendment->amendment_date !== null && $amendment->changedArticles->isNotEmpty()) {
            try {
                $this->amendments->generateDraft($amendment, $request->user());

                Inertia::flash('toast', ['type' => 'success', 'message' => 'Data amandemen tersimpan dan draf dokumen siap dilihat.']);

                return back();
            } catch (RuntimeException $exception) {
                Inertia::flash('toast', ['type' => 'warning', 'message' => 'Data amandemen tersimpan, namun draf gagal dibuat: '.$exception->getMessage()]);

                return back();
            }
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data amandemen tersimpan.']);

        return back();
    }

    /**
     * Rendan saves the number and date of its Nota Dinas.
     */
    public function saveMemo(Request $request, Procurement $procurement, ProcurementAmendment $amendment): RedirectResponse
    {
        $this->belongs($procurement, $amendment);
        $this->authorize('forwardAmendment', [$procurement, $amendment]);

        $validated = $request->validate([
            'rendan_memo_number' => ['nullable', 'string', 'max:255'],
            'rendan_memo_date' => ['nullable', 'date'],
        ], [], [
            'rendan_memo_number' => 'nomor nota dinas amandemen',
            'rendan_memo_date' => 'tanggal nota dinas amandemen',
        ]);

        $this->amendments->update($amendment, $validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Nota dinas amandemen tersimpan.']);

        return back();
    }

    /**
     * Rendan hands the amendment to Laksdan.
     */
    public function forward(Request $request, Procurement $procurement, ProcurementAmendment $amendment): RedirectResponse
    {
        $this->belongs($procurement, $amendment);
        $this->authorize('forwardAmendment', [$procurement, $amendment]);

        $missing = $amendment->load('files')->missingMemo();

        if ($missing !== []) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Lengkapi dulu: '.implode(', ', $missing).'.']);

            return back();
        }

        $this->amendments->forward($amendment, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Amandemen {$amendment->roman()} diteruskan ke Laksdan dengan nomor {$amendment->number}."]);

        return back();
    }

    /**
     * Laksdan submits the filled-in amendment to TL Pengadaan.
     */
    public function submitIssue(Request $request, Procurement $procurement, ProcurementAmendment $amendment): RedirectResponse
    {
        $this->belongs($procurement, $amendment);
        $this->authorize('issueAmendment', [$procurement, $amendment]);

        $missing = $amendment->load(['changedArticles', 'files'])->missingIssue();

        if ($missing !== []) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Lengkapi dulu: '.implode(', ', $missing).'.']);

            return back();
        }

        try {
            $this->amendments->submitIssue($amendment, $request->user());
        } catch (RuntimeException $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "Amandemen {$amendment->roman()} diajukan ke TL Pengadaan untuk diterbitkan."]);

        return back();
    }

    /**
     * TL Pengadaan hands the amendment back to Laksdan.
     */
    public function returnIssue(Request $request, Procurement $procurement, ProcurementAmendment $amendment): RedirectResponse
    {
        $this->belongs($procurement, $amendment);
        $this->authorize('publishAmendment', [$procurement, $amendment]);

        $note = $request->validate(['note' => ['required', 'string', 'max:1000']], [], ['note' => 'catatan'])['note'];

        $this->amendments->returnIssue($amendment, $request->user(), trim($note));

        Inertia::flash('toast', ['type' => 'warning', 'message' => "Amandemen {$amendment->roman()} dikembalikan ke PIC Pelaksana."]);

        return back();
    }

    /**
     * TL Pengadaan issues the amendment submitted to them.
     */
    public function issue(Request $request, Procurement $procurement, ProcurementAmendment $amendment): RedirectResponse
    {
        $this->belongs($procurement, $amendment);
        $this->authorize('publishAmendment', [$procurement, $amendment]);

        $missing = $amendment->load(['changedArticles', 'files'])->missingIssue();

        if ($missing !== []) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Lengkapi dulu: '.implode(', ', $missing).'.']);

            return back();
        }

        try {
            $this->amendments->issue($amendment, $request->user());
        } catch (RuntimeException $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "Amandemen {$amendment->roman()} terbit."]);

        return back();
    }

    /**
     * File one of the amendment papers (proposer request papers, or Laksdan's
     * signed/validated final amendment document before publishing).
     */
    public function upload(UploadAmendmentFileRequest $request, Procurement $procurement, ProcurementAmendment $amendment): RedirectResponse
    {
        $this->belongs($procurement, $amendment);

        $kind = AmendmentFileKind::from($request->string('kind')->value());

        if ($kind->isIssuePaper()) {
            $this->authorize('issueAmendment', [$procurement, $amendment]);
        } elseif ($kind->isRendanPaper()) {
            $this->authorize('forwardAmendment', [$procurement, $amendment]);
        } else {
            $this->authorize('updateAmendment', [$procurement, $amendment]);

            // The attendance list is no longer asked for.
            abort_unless(in_array($kind, AmendmentFileKind::asked(), true), 422);
        }

        $this->amendments->attach($amendment, $kind, $request->file('file'), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$kind->label()} tersimpan."]);

        return back();
    }

    /**
     * Open a filed paper.
     */
    public function file(Request $request, Procurement $procurement, ProcurementAmendment $amendment, ProcurementAmendmentFile $file): StreamedResponse
    {
        $this->belongs($procurement, $amendment);
        abort_unless($file->procurement_amendment_id === $amendment->id, 404);
        $this->authorize('view', $procurement);

        abort_unless(Storage::disk('local')->exists($file->path), 404);

        return UploadedFileType::respond(Storage::disk('local'), $file->path, $file->file_name, $file->mime, ! $request->boolean('download'));
    }

    /**
     * Delete an amendment not issued yet.
     */
    public function destroy(Request $request, Procurement $procurement, ProcurementAmendment $amendment): RedirectResponse
    {
        $this->belongs($procurement, $amendment);
        $this->authorize('deleteAmendment', [$procurement, $amendment]);

        $roman = $amendment->roman();
        $this->amendments->delete($amendment, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Amandemen {$roman} dihapus."]);

        return back();
    }

    /**
     * TL Pengadaan appoints the PIC Pelaksana who carries the amendment on
     * (or clears it, leaving it to the job's own PIC Pelaksana).
     */
    public function assignPic(AssignAmendmentPicRequest $request, Procurement $procurement, ProcurementAmendment $amendment): RedirectResponse
    {
        $this->belongs($procurement, $amendment);
        $this->authorize('assignAmendmentPic', [$procurement, $amendment]);

        $pic = $request->integer('pic_id') ? User::query()->findOrFail($request->integer('pic_id')) : null;

        $this->amendments->assignPic($amendment, $pic, $request->user());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $pic !== null
                ? "{$pic->name} ditunjuk sebagai PIC Pelaksana Amandemen {$amendment->roman()}."
                : "Amandemen {$amendment->roman()} kembali dikerjakan PIC Pelaksana pengadaan.",
        ]);

        return back();
    }

    /**
     * TL ICC appoints the PIC Perencana who writes the amendment's Nota
     * Dinas at Rendan (or clears it, leaving it to the job's own).
     */
    public function assignRendanPic(AssignRequestPlannerRequest $request, Procurement $procurement, ProcurementAmendment $amendment): RedirectResponse
    {
        $this->belongs($procurement, $amendment);
        $this->authorize('assignAmendmentRendanPic', [$procurement, $amendment]);

        $pic = $request->integer('pic_id') ? User::query()->findOrFail($request->integer('pic_id')) : null;

        $this->amendments->assignPic($amendment, $pic, $request->user(), rendan: true);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $pic !== null
                ? "{$pic->name} ditunjuk sebagai PIC Perencana Amandemen {$amendment->roman()}."
                : "Amandemen {$amendment->roman()} kembali dikerjakan PIC Perencana pengadaan.",
        ]);

        return back();
    }

    /**
     * Send the amendment for approval.
     */
    public function submit(Request $request, Procurement $procurement, ProcurementAmendment $amendment): RedirectResponse
    {
        $this->belongs($procurement, $amendment);
        $this->authorize('updateAmendment', [$procurement, $amendment]);

        $missing = $amendment->load('files')->missingRequest();

        if ($missing !== []) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Lengkapi dulu: '.implode(', ', $missing).'.']);

            return back();
        }

        $this->amendments->submit($amendment, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Amandemen {$amendment->roman()} diajukan untuk persetujuan."]);

        return back();
    }

    /**
     * Approve or return the amendment at its current level.
     */
    public function decide(ReviewPlanningRequest $request, Procurement $procurement, ProcurementAmendment $amendment): RedirectResponse
    {
        $this->belongs($procurement, $amendment);
        $this->authorize('decideAmendment', [$procurement, $amendment]);

        $approved = $request->boolean('approved');

        $this->amendments->decide($amendment, $request->user(), $approved, $request->string('note')->trim()->value() ?: null);

        Inertia::flash('toast', [
            'type' => $approved ? 'success' : 'warning',
            'message' => $approved ? 'Permohonan amandemen disetujui.' : 'Amandemen dikembalikan ke pengusul.',
        ]);

        return back();
    }

    /**
     * An amendment is only reached through its own procurement.
     */
    protected function belongs(Procurement $procurement, ProcurementAmendment $amendment): void
    {
        abort_unless($amendment->procurement_id === $procurement->id, 404);
    }
}
