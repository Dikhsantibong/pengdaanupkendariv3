<?php

namespace App\Services;

use App\Enums\ActivityType;
use App\Enums\DeliveryOrderState;
use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\ContractNumberFormat;
use App\Models\DocumentType;
use App\Models\Procurement;
use App\Models\ProcurementContractItem;
use App\Models\ProcurementDeliveryOrder;
use App\Models\ProcurementDocument;
use App\Models\User;
use App\Notifications\ProcurementMilestone;
use App\Support\UploadedFileType;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Delivery Orders (DO) under a KHS contract.
 *
 * The proposer requests one (Nota Dinas usulan, its date and scan, and the
 * lines wanted from the contract's price list); their TL and the division's
 * Asman agree; Rendan (the planning side) adds the Nota Dinas DO and hands
 * it to Laksdan (the execution side), who dates it and issues the DO
 * document, numbered in sequence across every KHS contract.
 */
class DeliveryOrderService
{
    /**
     * Where the request scans are kept on the private disk.
     */
    private const DIRECTORY = 'delivery-orders';

    public function __construct(
        protected ProcurementService $procurements,
        protected DocumentGenerator $documents,
        protected AmendmentService $amendments,
    ) {}

    /**
     * Whether DOs can be called off under the procurement's contract: a KHS
     * SPK or PJ whose contract document exists.
     */
    public function available(Procurement $procurement): bool
    {
        return $procurement->usesDeliveryOrders() && $this->amendments->hasContract($procurement);
    }

    /**
     * Replace the contract's price list with the given lines, keeping the
     * lines that stay (so DO lines still point at them).
     *
     * @param  array<int, array{id?: int|null, group_name?: string|null, description: string, part_number?: string|null, unit: string, unit_price: int|float|string}>  $lines
     */
    public function saveContractItems(Procurement $procurement, array $lines): void
    {
        DB::transaction(function () use ($procurement, $lines): void {
            $kept = [];

            foreach (array_values($lines) as $index => $line) {
                $values = [
                    'sort_order' => $index + 1,
                    'group_name' => filled($line['group_name'] ?? null) ? trim((string) $line['group_name']) : null,
                    'description' => trim($line['description']),
                    'part_number' => filled($line['part_number'] ?? null) ? trim((string) $line['part_number']) : null,
                    'unit' => trim($line['unit']),
                    'unit_price' => $line['unit_price'],
                ];

                $existing = isset($line['id'])
                    ? $procurement->contractItems()->whereKey((int) $line['id'])->first()
                    : null;

                if ($existing !== null) {
                    $existing->update($values);
                    $kept[] = $existing->id;
                } else {
                    $kept[] = $procurement->contractItems()->create($values)->id;
                }
            }

            $procurement->contractItems()->whereNotIn('id', $kept)->delete();
        });
    }

    /**
     * Start a DO request, its description and contract date taken from the
     * procurement.
     */
    public function start(Procurement $procurement, User $author): ProcurementDeliveryOrder
    {
        return DB::transaction(function () use ($procurement, $author): ProcurementDeliveryOrder {
            Procurement::query()->whereKey($procurement->id)->lockForUpdate()->first();

            $order = new ProcurementDeliveryOrder([
                'contract_date' => $this->contractDate($procurement)?->toDateString(),
                'work_description' => Str::limit($procurement->name, 500, ''),
                'vendor_code' => $procurement->partner_vendor_code,
            ]);
            $order->procurement_id = $procurement->id;
            $order->sequence = (int) $procurement->deliveryOrders()->max('sequence') + 1;
            $order->created_by = $author->id;
            $order->save();

            return $order;
        });
    }

    /**
     * Delete a Delivery Order not issued yet, with its lines, its Nota Dinas
     * Usulan scan and the draft document drawn for it. An issued DO is part
     * of the contract and is never deleted.
     */
    public function delete(ProcurementDeliveryOrder $order, User $actor): void
    {
        if ($order->state === DeliveryOrderState::Terbit) {
            throw new \RuntimeException('Delivery Order yang sudah terbit tidak dapat dihapus.');
        }

        $procurement = $order->procurement;
        $documents = ProcurementDocument::query()
            ->where('procurement_delivery_order_id', $order->id)
            ->orWhere('id', $order->procurement_document_id)
            ->with('signedUploads')
            ->get();
        $paths = collect([$order->request_file_path, $order->supporting_file_path, $order->do_memo_file_path])
            ->merge($documents->flatMap(fn (ProcurementDocument $document) => $document->signedUploads->pluck('path')))
            ->filter()
            ->all();

        DB::transaction(function () use ($order, $documents, $procurement, $actor): void {
            $order->forceFill(['procurement_document_id' => null])->save();
            $documents->each(fn (ProcurementDocument $document) => $document->delete());
            $order->delete();

            $this->procurements->recordActivity(
                $procurement,
                $actor,
                ActivityType::Diperbarui,
                "Delivery Order ke-{$order->sequence} yang belum terbit dihapus.",
            );
        });

        Storage::disk('local')->delete($paths);
    }

    /**
     * Save the header fields of a step and, when given, the lines.
     *
     * Each line is drawn from the contract's price list: its wording and
     * unit price are copied, only the quantity is the DO's own.
     *
     * @param  array<string, mixed>  $attributes
     * @param  array<int, array{contract_item_id: int, quantity: int|float|string}>|null  $lines
     */
    public function save(ProcurementDeliveryOrder $order, array $attributes, ?array $lines = null): ProcurementDeliveryOrder
    {
        return DB::transaction(function () use ($order, $attributes, $lines): ProcurementDeliveryOrder {
            $order->fill($attributes)->save();

            if ($lines !== null) {
                /** @var Collection<int, ProcurementContractItem> $catalog */
                $catalog = $order->procurement->contractItems()->get()->keyBy('id');

                $order->items()->delete();

                foreach (array_values($lines) as $index => $line) {
                    $item = $catalog->get((int) $line['contract_item_id']);

                    if ($item === null) {
                        continue;
                    }

                    $order->items()->create([
                        'procurement_contract_item_id' => $item->id,
                        'sort_order' => $index + 1,
                        'group_name' => $item->group_name,
                        'description' => $item->description,
                        'part_number' => $item->part_number,
                        'quantity' => $line['quantity'],
                        'unit' => $item->unit,
                        'unit_price' => $item->unit_price,
                    ]);
                }
            }

            return $order->unsetRelation('items');
        });
    }

    /**
     * File the scan of the Nota Dinas usulan, replacing the previous one.
     */
    public function attachRequest(ProcurementDeliveryOrder $order, UploadedFile $file): void
    {
        // The stored name and type come from the content, never from what the
        // browser sent.
        $extension = UploadedFileType::extension($file);
        $path = $file->storeAs(
            self::DIRECTORY.'/'.$order->id,
            'nota-dinas-usulan-'.Str::random(12).'.'.$extension,
            'local',
        );

        $previous = $order->request_file_path;

        $order->forceFill([
            'request_file_path' => $path === false ? null : $path,
            'request_file_name' => Str::limit($file->getClientOriginalName(), 240, ''),
            'request_file_mime' => UploadedFileType::mime($file),
            'request_file_size' => $file->getSize() ?: null,
        ])->save();

        if ($previous !== null && $previous !== $path) {
            Storage::disk('local')->delete($previous);
        }
    }

    /**
     * File the proposer's Lampiran Pendukung, replacing the previous one.
     */
    public function attachSupporting(ProcurementDeliveryOrder $order, UploadedFile $file, User $uploader): void
    {
        $extension = UploadedFileType::extension($file);
        $path = $file->storeAs(
            self::DIRECTORY.'/'.$order->id,
            'lampiran-pendukung-'.Str::random(12).'.'.$extension,
            'local',
        );

        $previous = $order->supporting_file_path;

        $order->forceFill([
            'supporting_file_path' => $path === false ? null : $path,
            'supporting_file_name' => Str::limit($file->getClientOriginalName(), 240, ''),
            'supporting_file_mime' => UploadedFileType::mime($file),
            'supporting_file_size' => $file->getSize() ?: null,
            'supporting_file_uploaded_by' => $uploader->id,
            'supporting_file_uploaded_at' => now(),
        ])->save();

        if ($previous !== null && $previous !== $path) {
            Storage::disk('local')->delete($previous);
        }
    }

    /**
     * Send the request to the TL (or straight to the Asman), first time or
     * after it was returned.
     */
    public function submit(ProcurementDeliveryOrder $order, User $author): ProcurementDeliveryOrder
    {
        $returned = $order->state === DeliveryOrderState::Dikembalikan;
        $atTeamLeader = $this->teamLeaderOf($order) !== null;

        $order->forceFill([
            'state' => $atTeamLeader ? DeliveryOrderState::MenungguPersetujuanTl : DeliveryOrderState::MenungguPersetujuanAsman,
            'submitted_at' => now(),
            'tl_reviewed_at' => null,
            'tl_reviewed_by' => null,
            'director_reviewed_at' => null,
            'director_reviewed_by' => null,
            'revision' => $returned ? $order->revision + 1 : $order->revision,
        ])->save();

        $this->log($order, $author, ActivityType::DoDiajukan, "Permohonan DO ke-{$order->sequence} diajukan"
            .($returned ? " ulang (revisi ke-{$order->revision})" : '')
            .' ke '.($atTeamLeader ? 'TL' : 'Direksi Pekerjaan (Asman)').' untuk disetujui.');

        $this->notify($order, $this->nextRecipients($order), 'Permohonan DO menunggu persetujuan');

        return $order;
    }

    /**
     * The TL or Asman agrees (the Asman's approval hands it to Rendan), or
     * returns it to the proposer.
     */
    public function decide(ProcurementDeliveryOrder $order, User $reviewer, bool $approved, ?string $note = null): ProcurementDeliveryOrder
    {
        $atTeamLeader = $order->state === DeliveryOrderState::MenungguPersetujuanTl;
        // A TL whose division has no other Direksi Pekerjaan account decides
        // last (K3 KAM, Lingkungan): nobody else is there to wait on.
        $final = $atTeamLeader && $approved && $this->teamLeaderDecidesLast($order, $reviewer);
        $who = match (true) {
            $final => 'TL (Direksi Pekerjaan bidang)',
            $atTeamLeader => 'TL',
            default => 'Asman',
        };

        $order->forceFill([
            ...($atTeamLeader
                ? ['tl_reviewed_at' => now(), 'tl_reviewed_by' => $reviewer->id]
                : ['director_reviewed_at' => now(), 'director_reviewed_by' => $reviewer->id]),
            ...($final ? ['director_reviewed_at' => now(), 'director_reviewed_by' => $reviewer->id] : []),
            'state' => match (true) {
                ! $approved => DeliveryOrderState::Dikembalikan,
                $atTeamLeader && ! $final => DeliveryOrderState::MenungguPersetujuanAsman,
                default => DeliveryOrderState::DiRendan,
            },
            'review_note' => $note,
        ])->save();

        $this->log($order, $reviewer, match (true) {
            ! $approved => ActivityType::DoDikembalikan,
            $atTeamLeader && ! $final => ActivityType::DoDisetujuiTl,
            default => ActivityType::DoDisetujuiAsman,
        }, Str::limit($approved
            ? "Permohonan DO ke-{$order->sequence} disetujui {$who}".($atTeamLeader && ! $final ? '.' : ' dan diteruskan ke Rendan.')
            : "Permohonan DO ke-{$order->sequence} dikembalikan oleh {$who}.".($note !== null ? " Catatan: {$note}" : ''), 250));

        if ($approved) {
            $this->notify($order, $this->nextRecipients($order), $atTeamLeader && ! $final ? 'Permohonan DO menunggu persetujuan' : 'Isi Nota Dinas DO');
        } else {
            $this->notify($order, [$order->creator], 'Permohonan DO dikembalikan', $note);
        }

        return $order;
    }

    /**
     * Rendan hands the DO, with its Nota Dinas DO, to Laksdan. The DO
     * number is drawn then, the next on the DO format; Laksdan may correct it.
     */
    public function forward(ProcurementDeliveryOrder $order, User $actor): ProcurementDeliveryOrder
    {
        DB::transaction(function () use ($order, $actor): void {
            $format = ContractNumberFormat::forDeliveryOrders();

            if (blank($order->number) && $format !== null) {
                // One at a time, so two DOs never draw the same number.
                ContractNumberFormat::query()->whereKey($format->id)->lockForUpdate()->first();
                $order->number = $this->nextNumber($format);
                $order->contract_number_format_id = $format->id;
            }

            $order->forceFill([
                'state' => DeliveryOrderState::DiLaksdan,
                'order_date' => $order->order_date ?? now()->toDateString(),
                'forwarded_at' => now(),
                'forwarded_by' => $actor->id,
                'review_note' => null,
            ])->save();
        });

        $this->log($order, $actor, ActivityType::DoDiteruskanLaksdan, "Nota Dinas DO {$order->do_memo_number} dibuat dan DO ke-{$order->sequence} diteruskan ke Laksdan.");
        $this->notify($order, $this->nextRecipients($order), 'Terbitkan Delivery Order');

        return $order;
    }

    /**
     * Laksdan submits the filled-in DO to TL Pengadaan to issue; its
     * document is drawn now, for TL Pengadaan to look at.
     */
    public function submitIssue(ProcurementDeliveryOrder $order, User $actor): ProcurementDeliveryOrder
    {
        $this->documents->generateDeliveryOrder($order, $actor);

        $order->forceFill([
            'state' => DeliveryOrderState::MenungguTerbit,
            'issue_submitted_at' => now(),
            'issue_submitted_by' => $actor->id,
            'issue_return_note' => null,
        ])->save();

        $this->log($order, $actor, ActivityType::DoDiajukanTerbit, "Delivery Order {$order->number} diajukan ke TL Pengadaan untuk diterbitkan.");
        $this->notify($order, $this->nextRecipients($order), 'Terbitkan Delivery Order');

        return $order;
    }

    /**
     * TL Pengadaan hands the DO back to Laksdan to correct.
     */
    public function returnIssue(ProcurementDeliveryOrder $order, User $actor, ?string $note): ProcurementDeliveryOrder
    {
        $order->forceFill([
            'state' => DeliveryOrderState::DiLaksdan,
            'issue_return_note' => $note,
        ])->save();

        $this->log($order, $actor, ActivityType::DoPenerbitanDikembalikan, Str::limit("Delivery Order {$order->number} dikembalikan TL Pengadaan ke PIC Pelaksana.".($note !== null ? " Catatan: {$note}" : ''), 250));
        $this->notify($order, [$order->laksdanPic()], 'Delivery Order dikembalikan TL Pengadaan', $note);

        return $order;
    }

    /**
     * Appoint the PIC who carries the DO on at Laksdan (PIC Pelaksana) or at
     * Rendan (PIC Perencana), or clear it so the job's own PIC does.
     */
    public function assignPic(ProcurementDeliveryOrder $order, ?User $pic, User $actor, bool $rendan = false): ProcurementDeliveryOrder
    {
        $column = $rendan ? 'rendan_pic' : 'pic';
        $role = $rendan ? 'PIC Perencana' : 'PIC Pelaksana';

        if ($order->getAttribute($column.'_id') === $pic?->id) {
            return $order;
        }

        $order->forceFill([
            $column.'_id' => $pic?->id,
            $column.'_assigned_by' => $actor->id,
            $column.'_assigned_at' => now(),
        ])->save();

        $this->procurements->recordActivity(
            $order->procurement,
            $actor,
            ActivityType::PicDitunjuk,
            $pic !== null
                ? "{$pic->name} ditunjuk sebagai {$role} DO ke-{$order->sequence}."
                : "{$role} DO ke-{$order->sequence} dikembalikan ke {$role} pengadaan.",
            ['delivery_order_id' => $order->id, 'pic' => 'pelaksana'],
        );

        if ($pic !== null && $pic->is_active && ! $pic->is($actor)) {
            $this->notify($order, [$pic], "Anda ditunjuk sebagai {$role} DO");
        }

        return $order->refresh();
    }

    /**
     * File Rendan's Nota Dinas DO, replacing the previous one.
     */
    public function attachMemo(ProcurementDeliveryOrder $order, UploadedFile $file): void
    {
        $extension = UploadedFileType::extension($file);
        $path = $file->storeAs(
            self::DIRECTORY.'/'.$order->id,
            'nota-dinas-do-'.Str::random(12).'.'.$extension,
            'local',
        );

        $previous = $order->do_memo_file_path;

        $order->forceFill([
            'do_memo_file_path' => $path === false ? null : $path,
            'do_memo_file_name' => Str::limit($file->getClientOriginalName(), 240, ''),
            'do_memo_file_mime' => UploadedFileType::mime($file),
            'do_memo_file_size' => $file->getSize() ?: null,
        ])->save();

        if ($previous !== null && $previous !== $path) {
            Storage::disk('local')->delete($previous);
        }
    }

    /**
     * TL Pengadaan issues the DO: its document is drawn from the template.
     */
    public function issue(ProcurementDeliveryOrder $order, User $actor): ProcurementDeliveryOrder
    {
        $this->documents->generateDeliveryOrder($order, $actor);

        $order->forceFill([
            'state' => DeliveryOrderState::Terbit,
            'issued_at' => now(),
            'issued_by' => $actor->id,
        ])->save();

        $this->log($order, $actor, ActivityType::DoTerbit, "Delivery Order {$order->number} terbit.");
        $this->notify($order, [$order->creator, $order->laksdanPic()], 'Delivery Order terbit');

        return $order;
    }

    /**
     * The proposer's team leader, when the request goes to them first: the
     * same rule as a work proposal and an amendment.
     */
    public function teamLeaderOf(ProcurementDeliveryOrder $order): ?User
    {
        $leader = $order->creator?->teamLeader;
        $division = $order->procurement->work_director_id;

        if ($leader === null || ! $leader->is_active || $leader->trashed() || $leader->is($order->creator)) {
            return null;
        }

        $leadsDivision = $leader->work_director_id !== null
            && $leader->work_director_id === (int) $division
            && $leader->hasPermission(Permission::ApproveProposal);

        return $leadsDivision ? null : $leader;
    }

    /**
     * Whether the TL's approval is the last one: their division has no other
     * Direksi Pekerjaan account.
     */
    public function teamLeaderDecidesLast(ProcurementDeliveryOrder $order, User $teamLeader): bool
    {
        return ! $this->procurements->divisionHasApprover($order->procurement, $teamLeader, $order->created_by);
    }

    /**
     * Who decides at the Direksi Pekerjaan level: the division's Asman, or,
     * when the division has none, the requester's TL.
     *
     * @return Collection<int, User>
     */
    public function asmanLevelDeciders(ProcurementDeliveryOrder $order): Collection
    {
        $directors = User::query()->active()
            ->where('work_director_id', $order->procurement->work_director_id)
            ->whereKeyNot($order->created_by)
            ->get()
            ->filter(fn (User $user): bool => $user->hasPermission(Permission::ApproveProposal))
            ->values();

        $leader = $order->creator?->teamLeader;

        return $directors->isEmpty() && $leader !== null && $leader->is_active
            ? new Collection([$leader])
            : $directors;
    }

    /**
     * The next free DO number: one sequence across every KHS contract.
     */
    public function nextNumber(ContractNumberFormat $format): string
    {
        $year = (int) now()->format('Y');
        $highest = 0;

        ProcurementDeliveryOrder::query()
            ->whereNotNull('number')
            ->pluck('number')
            ->each(function (string $number) use ($format, $year, &$highest): void {
                $sequence = $format->sequenceIn($number, $year);

                if ($sequence !== null && $sequence > $highest) {
                    $highest = $sequence;
                }
            });

        return $format->compose(max($highest + 1, $format->starting_sequence), $year);
    }

    /**
     * Who acts next on the DO.
     *
     * @return array<int, User|null>
     */
    protected function nextRecipients(ProcurementDeliveryOrder $order): array
    {
        return match ($order->state) {
            DeliveryOrderState::MenungguPersetujuanTl => [$this->teamLeaderOf($order)],
            DeliveryOrderState::MenungguPersetujuanAsman => $this->asmanLevelDeciders($order)->all(),
            // The appointed or planning PIC, or TL ICC when none.
            DeliveryOrderState::DiRendan => $order->rendanPicUser() !== null
                ? [$order->rendanPicUser()]
                : User::query()->active()->withRole([UserRole::TeamLeaderIcc])->get()->all(),
            // The appointed or execution PIC, or TL Pengadaan when none.
            DeliveryOrderState::DiLaksdan => $order->laksdanPic() !== null
                ? [$order->laksdanPic()]
                : User::query()->active()->withRole([UserRole::TeamLeaderPengadaan])->get()->all(),
            DeliveryOrderState::MenungguTerbit => User::query()->active()->withRole([UserRole::TeamLeaderPengadaan])->get()->all(),
            default => [],
        };
    }

    /**
     * Tell the given people about the DO.
     *
     * @param  array<int, User|null>  $recipients
     */
    protected function notify(ProcurementDeliveryOrder $order, array $recipients, string $title, ?string $note = null): void
    {
        $procurement = $order->procurement;
        $message = "DO ke-{$order->sequence} {$procurement->number} - {$procurement->name}: {$order->state->label()}."
            .($note !== null ? " Catatan: {$note}" : '');

        collect($recipients)->filter()->unique('id')->each(fn (User $user) => $user->notify(new ProcurementMilestone($procurement, $title, $message, 'do')));
    }

    protected function log(ProcurementDeliveryOrder $order, User $actor, ActivityType $type, string $description): void
    {
        $this->procurements->recordActivity($order->procurement, $actor, $type, $description, ['delivery_order_id' => $order->id]);
    }

    /**
     * When the contract was drawn, as the DO refers to it.
     */
    protected function contractDate(Procurement $procurement): ?CarbonImmutable
    {
        $typeIds = DocumentType::query()->whereIn('code', AmendmentService::CONTRACT_DOCUMENTS)->pluck('id');

        $generated = $procurement->documents()
            ->whereNull('procurement_amendment_id')
            ->whereNull('procurement_delivery_order_id')
            ->whereIn('document_type_id', $typeIds)
            ->oldest('generated_at')
            ->value('generated_at');

        return $generated === null ? null : CarbonImmutable::parse($generated);
    }
}
