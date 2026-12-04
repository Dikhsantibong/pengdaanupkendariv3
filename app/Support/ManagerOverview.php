<?php

namespace App\Support;

use App\Enums\AmendmentState;
use App\Enums\BudgetType;
use App\Enums\CoaRequestStatus;
use App\Enums\DeliveryOrderState;
use App\Enums\PaymentApprovalState;
use App\Enums\PlanningApprovalState;
use App\Enums\ProposalState;
use App\Enums\StatusCategory;
use App\Models\BudgetPlan;
use App\Models\CoaRequest;
use App\Models\Procurement;
use App\Models\ProcurementActivity;
use App\Models\ProcurementAmendment;
use App\Models\ProcurementDeliveryOrder;
use App\Models\WorkDirector;
use Illuminate\Database\Eloquent\Builder;

/**
 * What the Manager UP watches: every job at every step, the budget behind
 * them, the amendments and DOs, the payments, the COA requests, and what
 * happened last. Read-only figures, drawn from every procurement.
 *
 * @phpstan-type Step array{key: string, label: string, total: int, tone: string}
 */
class ManagerOverview
{
    /**
     * How many entries the short lists show.
     */
    private const LIST_LIMIT = 8;

    /**
     * Everything the Manager dashboard shows beside the shared analytics.
     *
     * @return array<string, mixed>
     */
    public static function build(): array
    {
        return [
            'headline' => self::headline(),
            'steps' => self::steps(),
            'divisions' => self::divisions(),
            'budget' => self::budget(),
            'requests' => self::requests(),
            'payments' => self::payments(),
            'coa' => self::coa(),
            'overdue' => self::overdue(),
            'activities' => self::activities(),
        ];
    }

    /**
     * The top figures: how many jobs, where, and what they are worth.
     *
     * @return array<string, int|float>
     */
    public static function headline(): array
    {
        $byCategory = Procurement::query()
            ->toBase()
            ->join('progress_statuses', 'progress_statuses.id', '=', 'procurements.progress_status_id')
            ->whereNull('procurements.deleted_at')
            ->selectRaw('progress_statuses.category as category, count(*) as total')
            ->groupBy('progress_statuses.category')
            ->pluck('total', 'category');

        return [
            'total' => Procurement::query()->count(),
            'running' => (int) ($byCategory[StatusCategory::Berjalan->value] ?? 0),
            'completed' => (int) ($byCategory[StatusCategory::Selesai->value] ?? 0),
            'pending' => (int) ($byCategory[StatusCategory::Pending->value] ?? 0),
            'cancelled' => (int) ($byCategory[StatusCategory::Batal->value] ?? 0),
            'hpeValue' => (float) Procurement::query()->sum('hpe_value'),
            'contractValue' => (float) Procurement::query()->sum('value_after_negotiation'),
            'paidValue' => (float) Procurement::query()
                ->where('payment_approval_state', PaymentApprovalState::Disetujui->value)
                ->sum('value_after_negotiation'),
        ];
    }

    /**
     * Every step of the journey with how many jobs wait at it, in order.
     *
     * @return list<Step>
     */
    public static function steps(): array
    {
        $count = fn (callable $where): int => $where(Procurement::query())->count();
        $open = fn (Builder $query): Builder => $query->whereNull('completed_at');

        return [
            [
                'key' => 'usulan_tl',
                'label' => 'Usulan menunggu TL',
                'total' => $count(fn (Builder $q) => $open($q)->where('proposal_state', ProposalState::MenungguPersetujuanTl->value)),
                'tone' => 'usulan',
            ],
            [
                'key' => 'usulan_asman',
                'label' => 'Usulan menunggu Asman',
                'total' => $count(fn (Builder $q) => $open($q)->where('proposal_state', ProposalState::MenungguPersetujuan->value)),
                'tone' => 'usulan',
            ],
            [
                'key' => 'usulan_kembali',
                'label' => 'Usulan dikembalikan',
                'total' => $count(fn (Builder $q) => $open($q)->where('proposal_state', ProposalState::Dikembalikan->value)),
                'tone' => 'warning',
            ],
            [
                'key' => 'tunjuk_perencana',
                'label' => 'Menunggu PIC Perencana',
                'total' => $count(fn (Builder $q) => $open($q)
                    ->where('proposal_state', ProposalState::Disetujui->value)
                    ->whereNull('planner_id')),
                'tone' => 'perencanaan',
            ],
            [
                'key' => 'perencanaan',
                'label' => 'Perencanaan berjalan',
                'total' => $count(fn (Builder $q) => $open($q)
                    ->where('proposal_state', ProposalState::Disetujui->value)
                    ->whereNotNull('planner_id')
                    ->whereIn('planning_approval_state', [PlanningApprovalState::BelumDiajukan->value, PlanningApprovalState::Ditolak->value])),
                'tone' => 'perencanaan',
            ],
            [
                'key' => 'perencanaan_review',
                'label' => 'Perencanaan menunggu TL ICC',
                'total' => $count(fn (Builder $q) => $open($q)->where('planning_approval_state', PlanningApprovalState::MenungguPersetujuan->value)),
                'tone' => 'perencanaan',
            ],
            [
                'key' => 'pelaksanaan',
                'label' => 'Pelaksanaan berjalan',
                'total' => $count(fn (Builder $q) => $open($q)
                    ->where('planning_approval_state', PlanningApprovalState::Disetujui->value)
                    ->whereNull('finance_submitted_at')
                    ->where('execution_approval_state', '!=', PlanningApprovalState::MenungguPersetujuan->value)),
                'tone' => 'pelaksanaan',
            ],
            [
                'key' => 'pelaksanaan_review',
                'label' => 'Pelaksanaan menunggu TL Pengadaan',
                'total' => $count(fn (Builder $q) => $open($q)->where('execution_approval_state', PlanningApprovalState::MenungguPersetujuan->value)),
                'tone' => 'pelaksanaan',
            ],
            [
                'key' => 'penyerahan',
                'label' => 'Penyerahan menunggu persetujuan',
                'total' => $count(fn (Builder $q) => $open($q)->where('handover_approval_state', PlanningApprovalState::MenungguPersetujuan->value)),
                'tone' => 'keuangan',
            ],
            [
                'key' => 'pembayaran',
                'label' => 'Pembayaran menunggu TL / Asman',
                'total' => $count(fn (Builder $q) => $open($q)->whereIn('payment_approval_state', [
                    PaymentApprovalState::MenungguTl->value,
                    PaymentApprovalState::MenungguAsman->value,
                ])),
                'tone' => 'keuangan',
            ],
            [
                'key' => 'selesai',
                'label' => 'Selesai',
                'total' => $count(fn (Builder $q) => $q->whereNotNull('completed_at')),
                'tone' => 'selesai',
            ],
        ];
    }

    /**
     * Each division's jobs: how many, how far, and what they are worth.
     *
     * @return list<array{id: int, name: string, total: int, running: int, completed: int, hpe: float, contract: float}>
     */
    public static function divisions(): array
    {
        $rows = Procurement::query()
            ->toBase()
            ->leftJoin('progress_statuses', 'progress_statuses.id', '=', 'procurements.progress_status_id')
            ->whereNull('procurements.deleted_at')
            ->whereNotNull('procurements.work_director_id')
            ->selectRaw('procurements.work_director_id as id')
            ->selectRaw('count(*) as total')
            ->selectRaw('sum(case when progress_statuses.category = ? then 1 else 0 end) as running', [StatusCategory::Berjalan->value])
            ->selectRaw('sum(case when progress_statuses.category = ? then 1 else 0 end) as completed', [StatusCategory::Selesai->value])
            ->selectRaw('coalesce(sum(procurements.hpe_value), 0) as hpe')
            ->selectRaw('coalesce(sum(procurements.value_after_negotiation), 0) as contract')
            ->groupBy('procurements.work_director_id')
            ->get()
            ->keyBy('id');

        $names = WorkDirector::withTrashed()->whereIn('id', $rows->keys())->pluck('name', 'id');

        return array_values($rows
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'name' => (string) ($names[$row->id] ?? '-'),
                'total' => (int) $row->total,
                'running' => (int) $row->running,
                'completed' => (int) $row->completed,
                'hpe' => (float) $row->hpe,
                'contract' => (float) $row->contract,
            ])
            ->sortByDesc('total')
            ->all());
    }

    /**
     * The budget plan against the jobs drawn on it.
     *
     * @return array<string, mixed>
     */
    public static function budget(): array
    {
        $plans = BudgetPlan::query()->get();

        $byType = collect(BudgetType::cases())
            ->map(function (BudgetType $type) use ($plans): array {
                $rows = $plans->filter(fn (BudgetPlan $plan): bool => $plan->budget_type === $type);

                return [
                    'key' => $type->value,
                    'label' => $type->label(),
                    'count' => $rows->count(),
                    'planned' => (float) $rows->sum(fn (BudgetPlan $plan): float => $plan->plannedValue()),
                    'realization' => (float) $rows->sum(fn (BudgetPlan $plan): float => (float) $plan->realization_value),
                    'po' => (float) $rows->sum(fn (BudgetPlan $plan): float => (float) $plan->po_value),
                ];
            })
            ->values()
            ->all();

        $names = WorkDirector::withTrashed()->pluck('name', 'id');
        $hpeByDivision = Procurement::query()
            ->toBase()
            ->whereNull('deleted_at')
            ->selectRaw('work_director_id, coalesce(sum(hpe_value), 0) as hpe')
            ->groupBy('work_director_id')
            ->pluck('hpe', 'work_director_id');

        $byDivision = $plans
            ->groupBy('work_director_id')
            ->map(fn ($rows, $id): array => [
                'name' => (string) ($names[$id] ?? 'Tanpa bidang'),
                'count' => $rows->count(),
                'planned' => (float) $rows->sum(fn (BudgetPlan $plan): float => $plan->plannedValue()),
                'realization' => (float) $rows->sum(fn (BudgetPlan $plan): float => (float) $plan->realization_value),
                'hpe' => (float) ($hpeByDivision[$id] ?? 0),
            ])
            ->sortByDesc('planned')
            ->values()
            ->all();

        return [
            'count' => $plans->count(),
            'planned' => (float) $plans->sum(fn (BudgetPlan $plan): float => $plan->plannedValue()),
            'realization' => (float) $plans->sum(fn (BudgetPlan $plan): float => (float) $plan->realization_value),
            'po' => (float) $plans->sum(fn (BudgetPlan $plan): float => (float) $plan->po_value),
            // Plan lines no job has drawn on yet.
            'unproposed' => (int) $plans->pluck('work_director_id')
                ->filter()
                ->unique()
                ->sum(fn (int|string $id): int => BudgetPlan::unproposedFor((int) $id)->count()),
            'byType' => $byType,
            'byDivision' => $byDivision,
        ];
    }

    /**
     * Amendments and DOs: how many are in the works, waiting to be issued,
     * and issued.
     *
     * @return array<string, array<string, int>>
     */
    public static function requests(): array
    {
        $amendments = ProcurementAmendment::query()
            ->whereHas('procurement')
            ->toBase()
            ->selectRaw('state, count(*) as total')
            ->groupBy('state')
            ->pluck('total', 'state');
        $orders = ProcurementDeliveryOrder::query()
            ->whereHas('procurement')
            ->toBase()
            ->selectRaw('state, count(*) as total')
            ->groupBy('state')
            ->pluck('total', 'state');

        $sum = fn ($counts, array $states): int => (int) collect($states)->sum(fn ($state): int => (int) ($counts[$state->value] ?? 0));

        return [
            'amendments' => [
                'approval' => $sum($amendments, [AmendmentState::Draft, AmendmentState::MenungguPersetujuanTl, AmendmentState::MenungguPersetujuanAsman, AmendmentState::Dikembalikan]),
                'process' => $sum($amendments, [AmendmentState::DiRendan, AmendmentState::MenungguTlPengadaan]),
                'waiting' => $sum($amendments, [AmendmentState::MenungguTerbit]),
                'issued' => $sum($amendments, [AmendmentState::Disetujui]),
            ],
            'deliveryOrders' => [
                'approval' => $sum($orders, [DeliveryOrderState::Draft, DeliveryOrderState::MenungguPersetujuanTl, DeliveryOrderState::MenungguPersetujuanAsman, DeliveryOrderState::Dikembalikan]),
                'process' => $sum($orders, [DeliveryOrderState::DiRendan, DeliveryOrderState::DiLaksdan]),
                'waiting' => $sum($orders, [DeliveryOrderState::MenungguTerbit]),
                'issued' => $sum($orders, [DeliveryOrderState::Terbit]),
            ],
        ];
    }

    /**
     * Where the payments stand.
     *
     * @return array<string, int|float>
     */
    public static function payments(): array
    {
        $count = fn (array $states): int => Procurement::query()
            ->whereIn('payment_approval_state', array_map(fn (PaymentApprovalState $state): string => $state->value, $states))
            ->whereNotNull('finance_submitted_at')
            ->count();

        return [
            'preparing' => $count([PaymentApprovalState::BelumDiajukan]),
            'awaitingTl' => $count([PaymentApprovalState::MenungguTl]),
            'awaitingAsman' => $count([PaymentApprovalState::MenungguAsman]),
            'returned' => $count([PaymentApprovalState::Dikembalikan]),
            'paid' => Procurement::query()->where('payment_approval_state', PaymentApprovalState::Disetujui->value)->count(),
        ];
    }

    /**
     * The COA requests: waiting on Keuangan, and active.
     *
     * @return array<string, int>
     */
    public static function coa(): array
    {
        $counts = CoaRequest::query()
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'draft' => (int) ($counts[CoaRequestStatus::Draft->value] ?? 0),
            'pending' => (int) ($counts[CoaRequestStatus::Pending->value] ?? 0),
            'active' => (int) ($counts[CoaRequestStatus::Active->value] ?? 0),
        ];
    }

    /**
     * The open jobs past their target date, latest-due first.
     *
     * @return array{total: int, items: list<array<string, mixed>>}
     */
    public static function overdue(): array
    {
        $query = fn (): Builder => Procurement::query()
            ->inProgress()
            ->whereNotNull('target_completion_date')
            ->whereDate('target_completion_date', '<', now()->toDateString());

        return [
            'total' => $query()->count(),
            'items' => array_values($query()
                ->with(['workDirector', 'progressStatus'])
                ->orderBy('target_completion_date')
                ->limit(self::LIST_LIMIT)
                ->get()
                ->map(fn (Procurement $procurement): array => [
                    'id' => $procurement->id,
                    'number' => $procurement->number,
                    'name' => $procurement->name,
                    'division' => $procurement->workDirector->name,
                    'stage' => $procurement->currentStage()['label'],
                    'target' => $procurement->target_completion_date?->toDateString(),
                ])
                ->all()),
        ];
    }

    /**
     * What happened last, on any job.
     *
     * @return list<array<string, mixed>>
     */
    public static function activities(): array
    {
        return array_values(ProcurementActivity::query()
            ->whereHas('procurement')
            ->with(['user:id,name', 'procurement:id,number,name'])
            ->latest('id')
            ->limit(12)
            ->get()
            ->map(fn (ProcurementActivity $activity): array => [
                'id' => $activity->id,
                'description' => $activity->description,
                'user' => $activity->user?->name,
                'procurement' => [
                    'id' => $activity->procurement_id,
                    'number' => $activity->procurement?->number,
                    'name' => $activity->procurement?->name,
                ],
                'at' => $activity->created_at?->toIso8601String(),
            ])
            ->all());
    }
}
