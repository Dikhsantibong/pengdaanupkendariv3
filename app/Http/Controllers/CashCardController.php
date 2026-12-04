<?php

namespace App\Http\Controllers;

use App\Enums\CashCardState;
use App\Enums\UlGroup;
use App\Enums\UserRole;
use App\Http\Requests\CashCards\CashCardRequest;
use App\Models\BudgetPlan;
use App\Models\CashCard;
use App\Models\CashCardItem;
use App\Models\CoaRequest;
use App\Models\User;
use App\Services\CashCardService;
use App\Support\CashCardExport;
use App\Support\CashCardSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The Cash Card menu: the pengusul UL raises cards, their Manager UL
 * approves them, the PIC Keuangan of the UL gives them a PRK and a COA,
 * and TL Keuangan processes them.
 */
class CashCardController extends Controller
{
    public function __construct(protected CashCardService $cards) {}

    /**
     * The cards the user may see, with what waits on them first.
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', CashCard::class);

        /** @var User $user */
        $user = $request->user();
        $filters = $this->filters($request);

        $visible = fn (): Builder => CashCard::query()->visibleTo($user);
        $awaiting = fn (): Builder => $this->awaiting($visible(), $user);

        $cards = $this->filtered($filters, $user)
            ->paginate(15)
            ->withQueryString()
            ->through(fn (CashCard $card): array => $this->present($card, $user));

        $isFinance = $user->isAdministrator() || $user->role === UserRole::Keuangan;
        $group = $user->cashCardGroup();

        return Inertia::render('cash-cards/index', [
            'cards' => $cards,
            'filters' => $filters,
            'counts' => [
                'awaiting' => $awaiting()->count(),
                'all' => $visible()->count(),
            ],
            'states' => CashCardState::options(),
            'account' => [
                'role' => $user->role->label(),
                'group' => $group?->label(),
                'manager' => $user->role === UserRole::PengusulUl ? $user->teamLeader?->name : null,
            ],
            'canCreate' => $user->can('create', CashCard::class),
            'locations' => $group?->locations() ?? [],
            'periodYears' => CashCard::periodYears(),
            // The years to filter by: those cards are for, and around now.
            'filterYears' => CashCard::query()->visibleTo($user)->whereNotNull('period_year')->distinct()->pluck('period_year')
                ->map(fn (mixed $year): int => (int) $year)
                ->merge(CashCard::periodYears())
                ->unique()
                ->sortDesc()
                ->values()
                ->all(),
            'prkOptions' => $isFinance ? array_map(fn (array $plan): array => [
                'value' => $plan['value'],
                'label' => $plan['label'],
                'description' => $plan['description'],
            ], BudgetPlan::proposalOptions()) : [],
            'coaOptions' => $isFinance ? array_map(fn (array $coa): array => [
                'value' => $coa['value'],
                'label' => $coa['label'],
                'description' => $coa['description'],
                'summary' => $coa['summary'],
                'workDirector' => $coa['workDirector'],
            ], CoaRequest::activeOptions()) : [],
            'settings' => $user->can('manageSettings', CashCard::class) ? [
                'groups' => UlGroup::options(),
                'financePics' => CashCardSettings::financePics(),
                'financeUsers' => User::query()
                    ->active()
                    ->withRole([UserRole::Keuangan])
                    ->orderBy('name')
                    ->get(['id', 'name', 'position'])
                    ->map(fn (User $finance): array => [
                        'value' => $finance->id,
                        'label' => $finance->position ? "{$finance->name} ({$finance->position})" : $finance->name,
                    ])
                    ->all(),
            ] : null,
        ]);
    }

    /**
     * Download the cards the user sees, as filtered on screen, as an Excel
     * table: one sheet of cards, one of their Rincian Pekerjaan.
     */
    public function export(Request $request, CashCardExport $export): BinaryFileResponse
    {
        $this->authorize('viewAny', CashCard::class);

        /** @var User $user */
        $user = $request->user();
        $path = tempnam(sys_get_temp_dir(), 'cash-card');

        $filters = $this->filters($request);
        $export->write($this->filtered($filters, $user)->get(), $path);
        // The period in the name, when one is picked: cash-card-2026-12-….
        $period = implode('-', array_filter([$filters['year'], $filters['month'] === null ? null : sprintf('%02d', $filters['month'])]));

        return response()
            ->download($path, 'cash-card-'.($period === '' ? '' : $period.'-').now()->format('Ymd-His').'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend();
    }

    /**
     * Raise a cash card, as a draft or straight to the Manager UL.
     */
    public function store(CashCardRequest $request): RedirectResponse
    {
        $this->authorize('create', CashCard::class);

        /** @var User $user */
        $user = $request->user();
        $submit = $request->boolean('submit');
        $this->cards->create($request->cardData(), $request->itemRows(), $user, $submit);

        return $this->done($submit ? 'Cash card diajukan ke Manager UL.' : 'Cash card disimpan sebagai draft.');
    }

    /**
     * Change a draft or returned card, and submit it when asked.
     */
    public function update(CashCardRequest $request, CashCard $cashCard): RedirectResponse
    {
        $this->authorize('update', $cashCard);

        /** @var User $user */
        $user = $request->user();
        $submit = $request->boolean('submit');
        $this->cards->update($cashCard, $request->cardData(), $request->itemRows(), $user, $submit);

        return $this->done($submit ? 'Cash card diajukan ke Manager UL.' : 'Cash card disimpan.');
    }

    /**
     * Delete a card not processed yet.
     */
    public function destroy(CashCard $cashCard): RedirectResponse
    {
        $this->authorize('delete', $cashCard);

        $cashCard->delete();

        return $this->done('Cash card dihapus.');
    }

    /**
     * The Manager UL approves it.
     */
    public function approve(Request $request, CashCard $cashCard): RedirectResponse
    {
        $this->authorize('decide', $cashCard);

        $validated = $request->validate(['note' => ['nullable', 'string', 'max:2000']]);

        /** @var User $user */
        $user = $request->user();
        $this->cards->approve($cashCard, $user, $validated['note'] ?? null);

        return $this->done('Cash card disetujui dan diteruskan ke Keuangan.');
    }

    /**
     * The Manager UL hands it back to the pengusul.
     */
    public function return(Request $request, CashCard $cashCard): RedirectResponse
    {
        $this->authorize('returnToProposer', $cashCard);

        $validated = $request->validate(['note' => ['required', 'string', 'max:2000']], [], ['note' => 'catatan']);

        /** @var User $user */
        $user = $request->user();
        $this->cards->return($cashCard, $user, $validated['note']);

        return $this->done('Cash card dikembalikan ke pengusul untuk diperbaiki.');
    }

    /**
     * The PIC Keuangan gives it a PRK and a COA, and submits it when asked.
     */
    public function finance(Request $request, CashCard $cashCard): RedirectResponse
    {
        $this->authorize('fillFinance', $cashCard);

        $validated = $request->validate([
            'prk_number' => ['required', 'string', 'max:100'],
            'coa_code' => ['required', 'string', 'max:100'],
            'submit' => ['sometimes', 'boolean'],
        ], [], ['prk_number' => 'nomor PRK', 'coa_code' => 'nomor COA']);

        /** @var User $user */
        $user = $request->user();
        $submit = $request->boolean('submit');
        $this->cards->saveFinance($cashCard, $validated['prk_number'], $validated['coa_code'], $user, $submit);

        return $this->done($submit ? 'Cash card diajukan ke TL Keuangan.' : 'PRK dan COA disimpan.');
    }

    /**
     * TL Keuangan processes it.
     */
    public function process(Request $request, CashCard $cashCard): RedirectResponse
    {
        $this->authorize('process', $cashCard);

        /** @var User $user */
        $user = $request->user();
        $this->cards->process($cashCard, $user);

        return $this->done('Cash card selesai diproses.');
    }

    /**
     * TL Keuangan hands it back to the Staf Keuangan to be fixed, even once
     * processed.
     */
    public function returnToFinance(Request $request, CashCard $cashCard): RedirectResponse
    {
        $this->authorize('returnToFinance', $cashCard);

        $validated = $request->validate(['note' => ['required', 'string', 'max:2000']], [], ['note' => 'catatan']);

        /** @var User $user */
        $user = $request->user();
        $this->cards->returnToFinance($cashCard, $user, $validated['note']);

        return $this->done('Cash card dikembalikan ke staf Keuangan untuk diperbaiki.');
    }

    /**
     * The administrator sets the PIC Keuangan of each UL.
     */
    public function settings(Request $request): RedirectResponse
    {
        $this->authorize('manageSettings', CashCard::class);

        $financeIds = User::query()->active()->withRole([UserRole::Keuangan])->pluck('id')->all();
        $rules = [];

        foreach (UlGroup::cases() as $group) {
            $rules["pics.{$group->value}"] = ['nullable', 'integer', Rule::in($financeIds)];
        }

        $validated = $request->validate($rules, [], ['pics.*' => 'PIC Keuangan']);

        /** @var User $user */
        $user = $request->user();
        CashCardSettings::update($validated['pics'] ?? [], $user);

        return $this->done('PIC Keuangan cash card disimpan.');
    }

    /**
     * The cards waiting on the user: their drafts and returned cards, those
     * to approve, to fill in at Keuangan, or to process.
     *
     * @param  Builder<CashCard>  $query
     * @return Builder<CashCard>
     */
    protected function awaiting(Builder $query, User $user): Builder
    {
        if ($user->isAdministrator()) {
            return $query->where('state', '!=', CashCardState::Selesai->value);
        }

        return $query->where(function (Builder $builder) use ($user): void {
            $builder->where(fn (Builder $own) => $own
                ->where('proposed_by', $user->id)
                ->whereIn('state', [CashCardState::Draft->value, CashCardState::Dikembalikan->value]))
                ->orWhere(fn (Builder $manager) => $manager
                    ->where('manager_id', $user->id)
                    ->where('state', CashCardState::MenungguManager->value))
                ->orWhere(fn (Builder $finance) => $finance
                    ->where('finance_pic_id', $user->id)
                    ->where('state', CashCardState::DiKeuangan->value))
                ->orWhere(fn (Builder $lead) => $lead
                    ->where('state', CashCardState::MenungguTlKeuangan->value)
                    ->where(fn (Builder $who) => $who
                        ->whereIn('finance_pic_id', User::query()->select('id')->where('team_leader_id', $user->id))
                        ->orWhere(fn (Builder $self) => $self
                            ->where('finance_pic_id', $user->id)
                            ->whereNotIn('finance_pic_id', User::query()->select('id')->whereNotNull('team_leader_id')))));
        });
    }

    /**
     * The list's filters, from the query string.
     *
     * @return array{search: string|null, state: string|null, view: string, year: int|null, month: int|null}
     */
    protected function filters(Request $request): array
    {
        $year = $request->integer('year');
        $month = $request->integer('month');

        return [
            'search' => $request->string('search')->trim()->value() ?: null,
            'state' => CashCardState::tryFrom((string) $request->query('state'))?->value,
            'view' => $request->query('view') === 'all' ? 'all' : 'mine',
            // The period: a year, a month, or both.
            'year' => $year >= 2000 && $year <= 2100 ? $year : null,
            'month' => $month >= 1 && $month <= 12 ? $month : null,
        ];
    }

    /**
     * The cards the user sees under the given filters, newest change first:
     * those waiting on them (Perlu Tindakan) or every one they may see.
     *
     * @param  array{search: string|null, state: string|null, view: string, year: int|null, month: int|null}  $filters
     * @return Builder<CashCard>
     */
    protected function filtered(array $filters, User $user): Builder
    {
        $visible = CashCard::query()->visibleTo($user);

        return ($filters['view'] === 'mine' && ! $user->isAdministrator() ? $this->awaiting($visible, $user) : $visible)
            ->with(['items', 'proposer:id,name', 'manager:id,name', 'managerDecider:id,name', 'financePic:id,name,team_leader_id', 'financePic.teamLeader:id,name', 'financeSubmitter:id,name', 'processor:id,name', 'returner:id,name'])
            ->when($filters['search'], fn (Builder $query, string $search) => $query->where(fn (Builder $inner) => $inner
                ->where('title', 'like', "%{$search}%")
                ->orWhere('number', 'like', "%{$search}%")
                ->orWhere('location', 'like', "%{$search}%")))
            ->when($filters['state'], fn (Builder $query, string $state) => $query->where('state', $state))
            ->when($filters['year'], fn (Builder $query, int $year) => $query->where('period_year', $year))
            ->when($filters['month'], fn (Builder $query, int $month) => $query->where('period_month', $month))
            ->latest('updated_at')
            ->latest('id');
    }

    /**
     * One card as the page shows it.
     *
     * @return array<string, mixed>
     */
    protected function present(CashCard $card, User $user): array
    {
        return [
            'id' => $card->id,
            'number' => $card->number,
            'title' => $card->title,
            'ul_group' => $card->ul_group->value,
            'ul_group_label' => $card->ul_group->label(),
            'location' => $card->location,
            'period_year' => $card->period_year,
            'period_month' => $card->period_month,
            'period_label' => $card->periodLabel(),
            'value' => (float) $card->value,
            'volume' => $card->volume === null ? null : (float) $card->volume,
            'unit_of_measure' => $card->unit_of_measure,
            'items' => $card->items->map(fn (CashCardItem $item): array => [
                'id' => $item->id,
                'kind' => $item->kind,
                'description' => $item->description,
                'volume' => $item->volume === null ? null : (float) $item->volume,
                'unit' => $item->unit,
                'unit_price' => $item->unit_price === null ? null : (float) $item->unit_price,
            ])->values()->all(),
            'state' => $card->state->value,
            'state_label' => $card->state->label(),
            'proposer' => $card->proposer->name,
            'manager' => $card->manager?->name,
            'submitted_at' => $card->submitted_at?->toIso8601String(),
            'manager_decided_by' => $card->managerDecider?->name,
            'manager_decided_at' => $card->manager_decided_at?->toIso8601String(),
            'manager_note' => $card->manager_note,
            'finance_pic' => $card->financePic?->name,
            'finance_lead' => $card->financeLead()?->name,
            'prk_number' => $card->prk_number,
            'prk_description' => $card->prk_description,
            'coa_code' => $card->coa_code,
            'coa_description' => $card->coa_description,
            'finance_submitted_by' => $card->financeSubmitter?->name,
            'finance_submitted_at' => $card->finance_submitted_at?->toIso8601String(),
            'finance_return_note' => $card->finance_return_note,
            'processed_by' => $card->processor?->name,
            'processed_at' => $card->processed_at?->toIso8601String(),
            'returned_by' => $card->returner?->name,
            'returned_at' => $card->returned_at?->toIso8601String(),
            'returned_from' => $card->returned_from === null ? null : CashCardState::tryFrom($card->returned_from)?->returnedFromLabel(),
            // Back to the pengusul (from the Manager UL) or to the Staf
            // Keuangan (from TL Keuangan).
            'returned_to' => $card->returnedTo(),
            'return_note' => $card->return_note,
            'created_at' => $card->created_at?->toIso8601String(),
            'can' => [
                'update' => $user->can('update', $card),
                'delete' => $user->can('delete', $card),
                'decide' => $user->can('decide', $card),
                'finance' => $user->can('fillFinance', $card),
                'process' => $user->can('process', $card),
                'returnToFinance' => $user->can('returnToFinance', $card),
            ],
        ];
    }

    /**
     * Back to the page with a confirmation.
     */
    protected function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
