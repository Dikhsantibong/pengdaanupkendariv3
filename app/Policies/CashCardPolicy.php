<?php

namespace App\Policies;

use App\Enums\CashCardState;
use App\Enums\UserRole;
use App\Models\CashCard;
use App\Models\User;

/**
 * Who does what on a cash card: the pengusul UL raises it, their Manager UL
 * approves it, the PIC Keuangan of the UL gives it a PRK and a COA, and TL
 * Keuangan processes it. The administrator may stand in at every step.
 */
class CashCardPolicy
{
    /**
     * Whether the user opens the Cash Card menu.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdministrator()
            || in_array($user->role, [UserRole::ManagerUl, UserRole::PengusulUl, UserRole::Keuangan], true);
    }

    /**
     * Whether the user sees one cash card.
     */
    public function view(User $user, CashCard $card): bool
    {
        return CashCard::query()->visibleTo($user)->whereKey($card->id)->exists();
    }

    /**
     * Whether the user raises cash cards: a pengusul UL placed under a
     * Manager UL.
     */
    public function create(User $user): bool
    {
        return $user->role === UserRole::PengusulUl && $user->cashCardGroup() !== null;
    }

    /**
     * Whether the user changes or submits it: its pengusul, while it is a
     * draft or returned.
     */
    public function update(User $user, CashCard $card): bool
    {
        return $card->state->isEditable() && $card->proposed_by === $user->id;
    }

    /**
     * Whether the user deletes it: its pengusul while it is a draft or
     * returned, or the administrator until it is processed.
     */
    public function delete(User $user, CashCard $card): bool
    {
        if ($user->isAdministrator()) {
            return $card->state !== CashCardState::Selesai;
        }

        return $this->update($user, $card);
    }

    /**
     * Whether the user approves or returns it for the UL: its Manager UL.
     */
    public function decide(User $user, CashCard $card): bool
    {
        return $card->state === CashCardState::MenungguManager
            && ($user->isAdministrator() || ($user->role === UserRole::ManagerUl && $card->manager_id === $user->id));
    }

    /**
     * Whether the user hands it back to its pengusul to be fixed, even after
     * it was approved: its Manager UL until it is processed, its PIC
     * Keuangan while it is at Keuangan, its TL Keuangan from its desk on,
     * processed or not, and the administrator at any step once raised.
     */
    public function returnToProposer(User $user, CashCard $card): bool
    {
        $state = $card->state;

        if ($user->isAdministrator()) {
            return ! $state->isEditable();
        }

        if ($user->role === UserRole::ManagerUl && $card->manager_id === $user->id
            && in_array($state, [CashCardState::MenungguManager, CashCardState::DiKeuangan, CashCardState::MenungguTlKeuangan], true)) {
            return true;
        }

        if ($card->finance_pic_id !== null && $card->finance_pic_id === $user->id
            && in_array($state, [CashCardState::DiKeuangan, CashCardState::MenungguTlKeuangan], true)) {
            return true;
        }

        return in_array($state, [CashCardState::MenungguTlKeuangan, CashCardState::Selesai], true)
            && $card->financeLead()?->id === $user->id;
    }

    /**
     * Whether the user gives it its PRK and COA: the PIC Keuangan of its UL.
     */
    public function fillFinance(User $user, CashCard $card): bool
    {
        return $card->state === CashCardState::DiKeuangan
            && ($user->isAdministrator() || ($card->finance_pic_id !== null && $card->finance_pic_id === $user->id));
    }

    /**
     * Whether the user processes it or hands it back: TL Keuangan above its
     * PIC Keuangan.
     */
    public function process(User $user, CashCard $card): bool
    {
        return $card->state === CashCardState::MenungguTlKeuangan
            && ($user->isAdministrator() || $card->financeLead()?->id === $user->id);
    }

    /**
     * Whether the user sets the PIC Keuangan of each UL.
     */
    public function manageSettings(User $user): bool
    {
        return $user->isAdministrator();
    }
}
