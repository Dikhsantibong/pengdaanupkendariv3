<?php

namespace App\Models;

use App\Enums\AmendmentFileKind;
use App\Enums\AmendmentState;
use App\Support\IndonesianNumber;
use Carbon\CarbonImmutable;
use Database\Factories\ProcurementAmendmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One amendment (Amandemen I, II, ...) of a procurement's contract.
 *
 * @property int $id
 * @property int $procurement_id
 * @property int $sequence
 * @property int|null $contract_number_format_id
 * @property string|null $number
 * @property AmendmentState $state
 * @property CarbonImmutable|null $amendment_date
 * @property CarbonImmutable|null $contract_date
 * @property CarbonImmutable|null $meeting_date
 * @property string|null $memo_number
 * @property CarbonImmutable|null $memo_date
 * @property string|null $request_number
 * @property CarbonImmutable|null $request_date
 * @property int|null $created_by
 * @property CarbonImmutable|null $submitted_at
 * @property CarbonImmutable|null $tl_reviewed_at
 * @property int|null $tl_reviewed_by
 * @property CarbonImmutable|null $director_reviewed_at
 * @property int|null $director_reviewed_by
 * @property CarbonImmutable|null $reviewed_at
 * @property int|null $reviewed_by
 * @property CarbonImmutable|null $issued_at
 * @property int|null $issued_by
 * @property string|null $review_note
 * @property int $revision
 * @property int|null $procurement_document_id
 * @property int|null $pic_id The PIC Pelaksana TL Pengadaan appointed to carry it on.
 * @property int|null $pic_assigned_by
 * @property CarbonImmutable|null $pic_assigned_at
 * @property int|null $rendan_pic_id The PIC Perencana TL ICC appointed for Rendan.
 * @property int|null $rendan_pic_assigned_by
 * @property CarbonImmutable|null $rendan_pic_assigned_at
 * @property string|null $rendan_memo_number Rendan's Nota Dinas.
 * @property CarbonImmutable|null $rendan_memo_date
 * @property CarbonImmutable|null $forwarded_at
 * @property int|null $forwarded_by
 * @property CarbonImmutable|null $issue_submitted_at
 * @property int|null $issue_submitted_by
 * @property string|null $issue_return_note Why TL Pengadaan handed it back.
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Procurement $procurement
 */
#[Fillable([
    'number',
    'amendment_date',
    'contract_date',
    'meeting_date',
    'memo_number',
    'memo_date',
    'request_number',
    'request_date',
    'rendan_memo_number',
    'rendan_memo_date',
])]
class ProcurementAmendment extends Model
{
    /** @use HasFactory<ProcurementAmendmentFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'state' => 'draft',
        'revision' => 0,
    ];

    /**
     * The procurement whose contract is amended.
     *
     * @return BelongsTo<Procurement, $this>
     */
    public function procurement(): BelongsTo
    {
        return $this->belongsTo(Procurement::class)->withTrashed();
    }

    /**
     * The PIC Pelaksana appointed to carry the amendment on.
     *
     * @return BelongsTo<User, $this>
     */
    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_id')->withTrashed();
    }

    /**
     * Who appointed the PIC.
     *
     * @return BelongsTo<User, $this>
     */
    public function picAssigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_assigned_by')->withTrashed();
    }

    /**
     * Who carries the amendment on at Laksdan: the appointed PIC, else the
     * job's own PIC Pelaksana.
     */
    public function laksdanPic(): ?User
    {
        if ($this->pic_id !== null) {
            return $this->pic;
        }

        return $this->procurement->executor;
    }

    /**
     * The PIC Perencana appointed for Rendan.
     *
     * @return BelongsTo<User, $this>
     */
    public function rendanPic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rendan_pic_id')->withTrashed();
    }

    /**
     * Who appointed the Rendan PIC.
     *
     * @return BelongsTo<User, $this>
     */
    public function rendanPicAssigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rendan_pic_assigned_by')->withTrashed();
    }

    /**
     * Who writes the Nota Dinas at Rendan: the appointed PIC, else the job's
     * own PIC Perencana.
     */
    public function rendanPicUser(): ?User
    {
        if ($this->rendan_pic_id !== null) {
            return $this->rendanPic;
        }

        return $this->procurement->planner;
    }

    /**
     * Who handed it to Laksdan.
     *
     * @return BelongsTo<User, $this>
     */
    public function forwarder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'forwarded_by')->withTrashed();
    }

    /**
     * Who submitted it to TL Pengadaan.
     *
     * @return BelongsTo<User, $this>
     */
    public function issueSubmitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issue_submitted_by')->withTrashed();
    }

    /**
     * Rendan's Nota Dinas, filed.
     */
    public function rendanMemoFile(): ?ProcurementAmendmentFile
    {
        /** @var ProcurementAmendmentFile|null $file */
        $file = $this->relationLoaded('files')
            ? $this->files->where('kind', AmendmentFileKind::NotaDinasRendan)->last()
            : $this->files()->where('kind', AmendmentFileKind::NotaDinasRendan->value)->latest('id')->first();

        return $file;
    }

    /**
     * What Rendan still owes before handing it to Laksdan.
     *
     * @return array<int, string>
     */
    public function missingMemo(): array
    {
        return array_values(array_filter([
            blank($this->rendan_memo_number) ? 'Nomor Nota Dinas Amandemen' : null,
            $this->rendan_memo_date === null ? 'Tanggal Nota Dinas Amandemen' : null,
            $this->rendanMemoFile() === null ? 'Unggahan dokumen Nota Dinas Amandemen' : null,
        ]));
    }

    /**
     * Who drew the amendment up.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    /**
     * The articles that change.
     *
     * @return HasMany<ProcurementAmendmentChange, $this>
     */
    public function changedArticles(): HasMany
    {
        return $this->hasMany(ProcurementAmendmentChange::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * The papers filed with the request.
     *
     * @return HasMany<ProcurementAmendmentFile, $this>
     */
    public function files(): HasMany
    {
        return $this->hasMany(ProcurementAmendmentFile::class)->oldest('id');
    }

    /**
     * The amendment document drawn from its template.
     *
     * @return BelongsTo<ProcurementDocument, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(ProcurementDocument::class, 'procurement_document_id');
    }

    /**
     * The team leader, Asman and TL Pengadaan who decided.
     *
     * @return BelongsTo<User, $this>
     */
    public function teamLeaderReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tl_reviewed_by')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function directorReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'director_reviewed_by')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by')->withTrashed();
    }

    /**
     * The execution side (Laksdan) user who issued it.
     *
     * @return BelongsTo<User, $this>
     */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by')->withTrashed();
    }

    /**
     * The roman numeral of the amendment: I, II, III ...
     */
    public function roman(): string
    {
        return IndonesianNumber::roman($this->sequence);
    }

    /**
     * What the proposer still owes before the request can be sent: the Nota
     * Dinas usulan (number, date, scan) and the Notulen. The partner's
     * request letter is optional.
     *
     * @return array<int, string>
     */
    public function missingRequest(): array
    {
        $filed = $this->files
            ->map(fn (ProcurementAmendmentFile $file): string => $file->kind->value)
            ->unique()
            ->all();

        $missing = array_values(array_filter([
            blank($this->memo_number) ? 'Nomor Nota Dinas Usulan' : null,
            $this->memo_date === null ? 'Tanggal Nota Dinas Usulan' : null,
        ]));

        foreach (AmendmentFileKind::asked() as $kind) {
            if ($kind->isRequired() && ! in_array($kind->value, $filed, true)) {
                $missing[] = $kind->label();
            }
        }

        return $missing;
    }

    /**
     * The signed/validated final amendment document uploaded before issuing.
     */
    public function validatedDocument(): ?ProcurementAmendmentFile
    {
        if ($this->relationLoaded('files')) {
            /** @var ProcurementAmendmentFile|null $file */
            $file = $this->files->where('kind', AmendmentFileKind::DokumenTervalidasi)->last();

            return $file;
        }

        return $this->files()
            ->where('kind', AmendmentFileKind::DokumenTervalidasi->value)
            ->latest('id')
            ->first();
    }

    /**
     * What Laksdan still owes before the amendment is issued.
     *
     * @return array<int, string>
     */
    public function missingIssue(): array
    {
        $hasValidated = $this->validatedDocument() !== null;

        return array_values(array_filter([
            blank($this->number) ? 'Nomor Amandemen' : null,
            $this->amendment_date === null ? 'Tanggal Amandemen' : null,
            $this->changedArticles->isEmpty() ? 'Minimal satu perubahan pasal' : null,
            ! $hasValidated ? AmendmentFileKind::DokumenTervalidasi->label() : null,
        ]));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'state' => AmendmentState::class,
            'sequence' => 'integer',
            'revision' => 'integer',
            'amendment_date' => 'date',
            'contract_date' => 'date',
            'meeting_date' => 'date',
            'memo_date' => 'date',
            'request_date' => 'date',
            'submitted_at' => 'datetime',
            'tl_reviewed_at' => 'datetime',
            'director_reviewed_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'issued_at' => 'datetime',
            'pic_assigned_at' => 'datetime',
            'rendan_pic_assigned_at' => 'datetime',
            'rendan_memo_date' => 'date',
            'forwarded_at' => 'datetime',
            'issue_submitted_at' => 'datetime',
        ];
    }
}
