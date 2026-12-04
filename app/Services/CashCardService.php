<?php

namespace App\Services;

use App\Enums\CashCardState;
use App\Models\BudgetPlan;
use App\Models\CashCard;
use App\Models\CoaRequest;
use App\Models\User;
use App\Support\CashCardSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Moves a cash card along its road: pengusul UL → Manager UL → PIC Keuangan
 * (PRK and COA) → TL Keuangan, where it ends.
 */
class CashCardService
{
    /**
     * Raise a new cash card, as a draft or straight to the Manager UL.
     *
     * @param  array{title: string, location: string, period_year: int, period_month: int, value: float, volume: float|null, unit_of_measure: string|null}  $data
     * @param  list<array{kind: string, description: string, volume: float|null, unit: string|null, unit_price: float|null}>  $items
     */
    public function create(array $data, array $items, User $proposer, bool $submit): CashCard
    {
        $group = $proposer->cashCardGroup();

        if ($group === null) {
            throw ValidationException::withMessages(['title' => 'Akun Anda belum berada di bawah Manager UL.']);
        }

        $card = new CashCard($data);

        DB::transaction(function () use ($card, $group, $proposer, $items): void {
            $card->forceFill([
                'ul_group' => $group,
                'proposed_by' => $proposer->id,
                'state' => CashCardState::Draft,
            ])->save();

            $this->replaceItems($card, $items);
        });

        if ($submit) {
            $this->submit($card, $proposer);
        }

        return $card;
    }

    /**
     * Change a draft or returned card, and submit it when asked.
     *
     * @param  array{title: string, location: string, period_year: int, period_month: int, value: float, volume: float|null, unit_of_measure: string|null}  $data
     * @param  list<array{kind: string, description: string, volume: float|null, unit: string|null, unit_price: float|null}>  $items
     */
    public function update(CashCard $card, array $data, array $items, User $proposer, bool $submit): CashCard
    {
        DB::transaction(function () use ($card, $data, $items): void {
            $card->fill($data)->save();
            $this->replaceItems($card, $items);
        });

        if ($submit) {
            $this->submit($card, $proposer);
        }

        return $card;
    }

    /**
     * Put the Rincian Pekerjaan in place of the card's current one, in the
     * order typed.
     *
     * @param  list<array{kind: string, description: string, volume: float|null, unit: string|null, unit_price: float|null}>  $items
     */
    protected function replaceItems(CashCard $card, array $items): void
    {
        $card->items()->delete();
        $card->items()->createMany(array_map(
            fn (array $item, int $index): array => [...$item, 'sort_order' => $index],
            $items,
            array_keys($items),
        ));
        $card->unsetRelation('items');
    }

    /**
     * Send it to the pengusul's Manager UL.
     */
    public function submit(CashCard $card, User $proposer): void
    {
        $manager = $proposer->teamLeader;

        if ($manager === null || $proposer->cashCardGroup() === null) {
            throw ValidationException::withMessages(['title' => 'Akun Anda belum berada di bawah Manager UL.']);
        }

        DB::transaction(function () use ($card, $manager): void {
            // Raised again after a return, it starts the road anew: the
            // earlier decisions are cleared (the PRK and COA stay, to be
            // checked again by Keuangan).
            $card->forceFill([
                'number' => $card->number ?? $this->nextNumber(),
                'state' => CashCardState::MenungguManager,
                'manager_id' => $manager->id,
                'submitted_at' => now(),
                'manager_decided_by' => null,
                'manager_decided_at' => null,
                'manager_note' => null,
                'finance_submitted_by' => null,
                'finance_submitted_at' => null,
                'finance_return_note' => null,
                'processed_by' => null,
                'processed_at' => null,
            ])->save();
        });
    }

    /**
     * The Manager UL approves it: on to the PIC Keuangan of the UL.
     */
    public function approve(CashCard $card, User $manager, ?string $note): void
    {
        $pic = CashCardSettings::financePicFor($card->ul_group);

        if ($pic === null) {
            throw ValidationException::withMessages([
                'note' => "PIC Keuangan untuk {$card->ul_group->label()} belum ditentukan Super Admin.",
            ]);
        }

        $card->forceFill([
            'state' => CashCardState::DiKeuangan,
            'manager_decided_by' => $manager->id,
            'manager_decided_at' => now(),
            'manager_note' => $note,
            'finance_pic_id' => $pic->id,
        ])->save();
    }

    /**
     * The Manager UL hands it back to the pengusul to be fixed, with a note.
     * Raised again, it goes through every step anew.
     */
    public function return(CashCard $card, User $by, string $note): void
    {
        $card->forceFill([
            'state' => CashCardState::Dikembalikan,
            'returned_by' => $by->id,
            'returned_at' => now(),
            'returned_from' => $card->state->value,
            'return_note' => $note,
        ])->save();
    }

    /**
     * The PIC Keuangan gives it its PRK and COA, and submits it to TL
     * Keuangan when asked.
     */
    public function saveFinance(CashCard $card, string $prk, string $coa, User $pic, bool $submit): void
    {
        $plan = BudgetPlan::query()->where('prk_induk', $prk)->orderBy('id')->first();
        $coaRequest = CoaRequest::query()->active()->where('coa_code', $coa)->latest('activated_at')->first();

        if ($plan === null) {
            throw ValidationException::withMessages(['prk_number' => 'Nomor PRK tidak tersedia di Perencanaan Anggaran.']);
        }

        if ($coaRequest === null) {
            throw ValidationException::withMessages(['coa_code' => 'Nomor COA tidak tersedia atau belum aktif.']);
        }

        $card->forceFill([
            'prk_number' => $plan->prk_induk,
            'prk_description' => $plan->description(),
            'coa_code' => $coaRequest->coa_code,
            'coa_description' => $coaRequest->description,
        ]);

        if ($submit) {
            $card->forceFill([
                'state' => CashCardState::MenungguTlKeuangan,
                'finance_submitted_by' => $pic->id,
                'finance_submitted_at' => now(),
                'finance_return_note' => null,
            ]);
        }

        $card->save();
    }

    /**
     * TL Keuangan processes it: the end of its road.
     */
    public function process(CashCard $card, User $lead): void
    {
        $card->forceFill([
            'state' => CashCardState::Selesai,
            'processed_by' => $lead->id,
            'processed_at' => now(),
        ])->save();
    }

    /**
     * TL Keuangan hands it back to the Staf Keuangan to be fixed, with a
     * note: while it waits on them, or once processed, which undoes the
     * processing. The staff submits it to TL Keuangan again.
     */
    public function returnToFinance(CashCard $card, User $lead, string $note): void
    {
        $card->forceFill([
            'state' => CashCardState::DiKeuangan,
            'finance_return_note' => $note,
            'returned_by' => $lead->id,
            'returned_at' => now(),
            'returned_from' => $card->state->value,
            'return_note' => $note,
            'processed_by' => null,
            'processed_at' => null,
        ])->save();
    }

    /**
     * The next number: CC/{year}/{running}, counted per year.
     */
    protected function nextNumber(): string
    {
        $prefix = 'CC/'.now()->format('Y').'/';
        $last = CashCard::query()
            ->where('number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->pluck('number')
            ->map(fn (string $number): int => (int) substr($number, strlen($prefix)))
            ->max() ?? 0;

        return $prefix.str_pad((string) ($last + 1), 4, '0', STR_PAD_LEFT);
    }
}
