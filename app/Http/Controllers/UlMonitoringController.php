<?php

namespace App\Http\Controllers;

use App\Enums\FinanceSection;
use App\Enums\PaymentApprovalState;
use App\Enums\PlanningApprovalState;
use App\Enums\ProcurementStage;
use App\Enums\ProposalState;
use App\Enums\StatusCategory;
use App\Enums\UlGroup;
use App\Enums\UserRole;
use App\Models\DocumentType;
use App\Models\Procurement;
use App\Models\ProcurementChecklist;
use App\Models\TargetUnit;
use App\Models\User;
use App\Support\DashboardStage;
use App\Support\ProposalDocuments;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Read-only UL procurement monitoring room: exposes procurement stage progress
 * and checklist/document completion statuses for a single UL without exposing
 * financial figures, uploaded file names, previews, or download links.
 */
class UlMonitoringController extends Controller
{
    /**
     * Show the UL-scoped list of procurements with stage summary counts.
     */
    public function index(Request $request): Response
    {
        $access = $this->resolveAccess($request);
        $group = $access['group'];
        $unitIds = $access['unitIds'];
        $scopeLabel = $access['scopeLabel'];

        $base = fn (): Builder => Procurement::query()
            ->when($unitIds !== null, fn (Builder $query) => $query->forTargetUnitIds($unitIds));

        $stageCounts = DashboardStage::counts($base());
        $stageCounts['total'] = array_sum($stageCounts);

        $search = $request->string('search')->trim()->value() ?: null;
        $stageFilter = $request->string('stage')->value() ?: null;
        $allowedStages = array_keys(DashboardStage::LABELS);
        $stage = $stageFilter !== null && in_array($stageFilter, $allowedStages, true) ? $stageFilter : null;

        $unitOptions = $this->unitOptionsForIds($unitIds);
        $allowedUnitIds = array_column($unitOptions, 'value');
        $requestedUnitId = $request->integer('target_unit_id') ?: null;
        $targetUnitId = $requestedUnitId !== null && in_array($requestedUnitId, $allowedUnitIds, true) ? $requestedUnitId : null;

        $procurements = $base()
            ->with([
                'targetUnit',
                'targetUnits',
                'workDirector',
                'progressStatus',
                'planner:id,name',
                'executor:id,name',
                'checklists.checklistItem',
            ])
            ->when($search !== null, fn (Builder $query) => $query->where(function (Builder $inner) use ($search): void {
                $inner->where('number', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            }))
            ->when($stage !== null, fn (Builder $query) => DashboardStage::where($query, $stage))
            ->when($targetUnitId !== null, fn (Builder $query) => $query->where(function (Builder $inner) use ($targetUnitId): void {
                $inner->where('procurements.target_unit_id', $targetUnitId)
                    ->orWhereHas('targetUnits', fn (Builder $units) => $units->where('target_units.id', $targetUnitId));
            }))
            ->latest('procurements.id')
            ->paginate(15)
            ->withQueryString()
            ->through(function (Procurement $procurement): array {
                $stageKey = $this->stageKeyOf($procurement);
                $mandatory = $procurement->checklists->filter(
                    fn (ProcurementChecklist $row): bool => ! ($row->checklistItem?->is_optional ?? false),
                );
                $total = $mandatory->count();
                $completed = $mandatory->where('is_completed', true)->count();

                return [
                    'id' => $procurement->id,
                    'number' => $procurement->number,
                    'name' => $procurement->name,
                    'target_units' => $procurement->targetUnitNames() ?: '—',
                    'work_director' => $procurement->workDirector?->name,
                    'stage' => $stageKey,
                    'stage_label' => DashboardStage::LABELS[$stageKey] ?? $stageKey,
                    'progress_status' => [
                        'name' => $procurement->progressStatus?->name ?? '—',
                        'category' => $procurement->progressStatus?->category?->value ?? StatusCategory::Pending->value,
                    ],
                    'planner' => $procurement->planner?->name,
                    'executor' => $procurement->executor?->name,
                    'target_completion_date' => $procurement->target_completion_date?->toDateString(),
                    'checklist_completed' => $completed,
                    'checklist_total' => $total,
                    'checklist_percent' => $total > 0 ? (int) round(($completed / $total) * 100) : 0,
                ];
            });

        return Inertia::render('ul-monitoring/index', [
            'ulGroup' => $group === null ? null : [
                'value' => $group->value,
                'label' => $group->label(),
                'units' => array_column($unitOptions, 'label'),
            ],
            'scopeLabel' => $scopeLabel,
            'stageCounts' => $stageCounts,
            'procurements' => $procurements,
            'filters' => [
                'search' => $search,
                'stage' => $stage,
                'target_unit_id' => $targetUnitId,
                'ul_group' => $group?->value,
            ],
            'unitOptions' => $unitOptions,
            'ulOptions' => $request->user()->isAdministrator() ? UlGroup::options() : [],
            'stageOptions' => collect(DashboardStage::LABELS)
                ->map(fn (string $label, string $value): array => ['value' => $value, 'label' => $label])
                ->values()
                ->all(),
        ]);
    }

    /**
     * Show one procurement's stage position and checklist/document completion
     * statuses strictly without file names, previews, or downloads.
     */
    public function show(Request $request, Procurement $procurement): Response
    {
        $access = $this->resolveAccess($request);
        $group = $access['group'];
        $unitIds = $access['unitIds'];
        $scopeLabel = $access['scopeLabel'];

        if ($unitIds !== null) {
            abort_unless(
                Procurement::query()->forTargetUnitIds($unitIds)->whereKey($procurement->id)->exists(),
                403,
            );
        }

        $procurement->load([
            'targetUnit',
            'targetUnits',
            'workDirector',
            'procurementMethod',
            'contractType',
            'progressStatus',
            'planner:id,name',
            'executor:id,name',
            'checklists.checklistItem.documentTypes',
            'checklists.files:id,procurement_checklist_id',
            'documents.signedUploads:id,procurement_document_id',
            'statusHistories',
        ]);

        $stages = [
            $this->buildProposalStage($procurement),
            $this->buildChecklistStage(
                key: 'perencanaan',
                label: 'Perencanaan',
                state: $this->planningStageState($procurement),
                statusLabel: $this->approvalLabel($procurement->planning_approval_state),
                rows: $procurement->checklists->where('stage', ProcurementStage::Perencanaan),
                procurement: $procurement,
            ),
            $this->buildChecklistStage(
                key: 'pelaksanaan',
                label: 'Pelaksanaan',
                state: $this->executionStageState($procurement),
                statusLabel: $this->approvalLabel($procurement->execution_approval_state),
                rows: $procurement->checklists->where('stage', ProcurementStage::Pelaksanaan),
                procurement: $procurement,
            ),
            $this->buildChecklistStage(
                key: 'penyerahan',
                label: 'Penyerahan',
                state: $this->handoverStageState($procurement),
                statusLabel: $this->approvalLabel($procurement->handover_approval_state),
                rows: $procurement->checklists->filter(
                    fn (ProcurementChecklist $row): bool => $row->financeSection() === FinanceSection::Penyerahan,
                ),
                procurement: $procurement,
            ),
            $this->buildChecklistStage(
                key: 'pembayaran',
                label: 'Pembayaran',
                state: $this->paymentStageState($procurement),
                statusLabel: $this->paymentApprovalLabel($procurement->payment_approval_state, $procurement->completed_at !== null),
                rows: $procurement->checklists->filter(
                    fn (ProcurementChecklist $row): bool => $row->financeSection() === FinanceSection::Pembayaran,
                ),
                procurement: $procurement,
            ),
        ];

        $stageKey = $this->stageKeyOf($procurement);

        return Inertia::render('ul-monitoring/show', [
            'ulGroup' => $group === null ? null : [
                'value' => $group->value,
                'label' => $group->label(),
            ],
            'scopeLabel' => $scopeLabel,
            'procurement' => [
                'id' => $procurement->id,
                'number' => $procurement->number,
                'name' => $procurement->name,
                'target_units' => $procurement->targetUnitNames() ?: '—',
                'work_director' => $procurement->workDirector?->name,
                'method' => $procurement->procurementMethod?->name,
                'contract_type' => $procurement->contractType?->name,
                'planner' => $procurement->planner?->name,
                'executor' => $procurement->executor?->name,
                'target_completion_date' => $procurement->target_completion_date?->toDateString(),
                'stage' => $stageKey,
                'stage_label' => DashboardStage::LABELS[$stageKey] ?? $stageKey,
                'progress_status' => [
                    'name' => $procurement->progressStatus?->name ?? '—',
                    'category' => $procurement->progressStatus?->category?->value ?? StatusCategory::Pending->value,
                ],
                'is_cancelled' => $procurement->progressStatus?->category === StatusCategory::Batal,
                'completed_at' => $procurement->completed_at?->toDateTimeString(),
            ],
            'stages' => $stages,
            'statusHistory' => $procurement->statusHistories
                ->sortByDesc(fn ($history): int => $history->created_at?->getTimestamp() ?? 0)
                ->values()
                ->map(fn ($history): array => [
                    'id' => $history->id,
                    'status_name' => $history->status_name ?: '—',
                    'changed_at' => $history->created_at?->toDateTimeString(),
                ])
                ->all(),
        ]);
    }

    /**
     * Resolve the UL group, allowed target unit IDs, and display scope label
     * for the current request.
     *
     * @return array{group: ?UlGroup, unitIds: ?list<int>, scopeLabel: string}
     */
    protected function resolveAccess(Request $request): array
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->role->isUlMonitorOnly()) {
            $unitIds = $user->monitoredTargetUnitIds();
            $unitNames = $unitIds === []
                ? []
                : TargetUnit::withTrashed()
                    ->whereIn('id', $unitIds)
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->pluck('name')
                    ->all();

            $ulUnitIds = $user->ul_group?->targetUnitIds() ?? [];
            $coversAllUl = $user->ul_group !== null
                && $ulUnitIds !== []
                && array_diff($ulUnitIds, $unitIds) === [];

            $scopeLabel = match (true) {
                $unitIds === [] => 'Belum ada unit ditandai',
                $coversAllUl => $user->ul_group->label(),
                count($unitNames) <= 2 => implode(', ', $unitNames),
                default => count($unitNames).' unit ditandai',
            };

            return [
                'group' => $user->ul_group,
                'unitIds' => $unitIds,
                'scopeLabel' => $scopeLabel,
            ];
        }

        if ($user->role === UserRole::ManagerUl) {
            abort_if($user->ul_group === null, 403);

            return [
                'group' => $user->ul_group,
                'unitIds' => $user->ul_group->targetUnitIds(),
                'scopeLabel' => $user->ul_group->label(),
            ];
        }

        if ($user->isAdministrator()) {
            $requested = $request->string('ul_group')->value();
            $group = $requested !== '' ? UlGroup::tryFrom($requested) : null;

            return [
                'group' => $group,
                'unitIds' => $group?->targetUnitIds(),
                'scopeLabel' => $group?->label() ?? 'Semua UL',
            ];
        }

        abort(403);
    }

    /**
     * Plant options inside the resolved target unit ID scope.
     *
     * @param  list<int>|null  $unitIds
     * @return list<array{value: int, label: string}>
     */
    protected function unitOptionsForIds(?array $unitIds): array
    {
        if ($unitIds === []) {
            return [];
        }

        $query = TargetUnit::query()->orderBy('sort_order')->orderBy('name');

        if ($unitIds !== null) {
            $query->whereIn('id', $unitIds);
        }

        return $query->get(['id', 'name'])
            ->map(fn (TargetUnit $unit): array => ['value' => $unit->id, 'label' => $unit->name])
            ->values()
            ->all();
    }

    /**
     * Compute the procurement's stage key consistently with DashboardStage.
     */
    protected function stageKeyOf(Procurement $procurement): string
    {
        if ($procurement->progressStatus?->category === StatusCategory::Batal) {
            return 'batal';
        }

        if ($procurement->completed_at !== null) {
            return 'selesai';
        }

        if ($procurement->finance_submitted_at !== null) {
            return 'keuangan';
        }

        if ($procurement->planning_approval_state === PlanningApprovalState::Disetujui) {
            return 'pelaksanaan';
        }

        if ($procurement->proposal_state === ProposalState::Disetujui) {
            return 'perencanaan';
        }

        return 'usulan';
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildProposalStage(Procurement $procurement): array
    {
        $types = DocumentType::query()
            ->whereIn('code', array_keys(ProposalDocuments::TYPES))
            ->get()
            ->sortBy(fn (DocumentType $type): int => (int) array_search($type->code, array_keys(ProposalDocuments::TYPES), true))
            ->values();

        $items = $types->map(function (DocumentType $type, int $index) use ($procurement): array {
            $document = $procurement->documents->firstWhere('document_type_id', $type->id);
            $isSigned = $document !== null && $document->signedUploads->isNotEmpty();

            return [
                'id' => 'proposal-'.$type->code,
                'order' => $index + 1,
                'name' => ProposalDocuments::TYPES[$type->code],
                'is_required' => true,
                'is_completed' => $isSigned,
                'completed_at' => $isSigned ? $document->updated_at?->toDateTimeString() : null,
                'document_status' => $isSigned
                    ? 'Tervalidasi'
                    : ($document !== null ? 'Draft' : 'Belum dilengkapi'),
            ];
        })->values()->all();

        $completed = count(array_filter($items, fn (array $item): bool => $item['is_completed']));
        $total = count($items);
        $state = $procurement->proposal_state === ProposalState::Disetujui ? 'done' : 'active';

        return [
            'key' => 'usulan',
            'label' => 'Usulan',
            'state' => $state,
            'status_label' => match ($procurement->proposal_state) {
                ProposalState::MenungguPersetujuanTl => 'Menunggu Persetujuan TL',
                ProposalState::MenungguPersetujuan => 'Menunggu Persetujuan Asman',
                ProposalState::Dikembalikan => 'Dikembalikan',
                ProposalState::Disetujui => 'Disetujui',
                default => 'Draft Usulan',
            },
            'completed_count' => $completed,
            'total_count' => $total,
            'items' => $items,
        ];
    }

    /**
     * @param  iterable<int, ProcurementChecklist>  $rows
     * @return array<string, mixed>
     */
    protected function buildChecklistStage(
        string $key,
        string $label,
        string $state,
        string $statusLabel,
        iterable $rows,
        Procurement $procurement,
    ): array {
        $sorted = collect($rows)
            ->sortBy(fn (ProcurementChecklist $row): int => (int) ($row->checklistItem?->sort_order ?? 999))
            ->values();

        $items = $sorted->map(function (ProcurementChecklist $row, int $index) use ($procurement): array {
            return [
                'id' => 'check-'.$row->id,
                'order' => $index + 1,
                'name' => $row->checklistItem?->name ?? 'Tahapan',
                'is_required' => ! ($row->checklistItem?->is_optional ?? false),
                'is_completed' => $row->is_completed,
                'completed_at' => $row->completed_at?->toDateTimeString(),
                'document_status' => $this->documentStatusFor($row, $procurement),
            ];
        })->all();

        $mandatory = array_filter($items, fn (array $item): bool => $item['is_required']);
        $completed = count(array_filter($mandatory, fn (array $item): bool => $item['is_completed']));
        $total = count($mandatory);

        return [
            'key' => $key,
            'label' => $label,
            'state' => $state,
            'status_label' => $statusLabel,
            'completed_count' => $completed,
            'total_count' => $total,
            'items' => $items,
        ];
    }

    /**
     * Pure document status string for a checklist row (never exposes file names or URLs).
     */
    protected function documentStatusFor(ProcurementChecklist $row, Procurement $procurement): ?string
    {
        if ($row->needsOwnUpload()) {
            return $row->files->isNotEmpty() ? 'Sudah diunggah' : 'Belum diunggah';
        }

        $docTypes = $row->checklistItem?->documentTypes ?? collect();

        if ($docTypes->isEmpty()) {
            return null;
        }

        $hasDraft = false;

        foreach ($docTypes as $type) {
            $document = $procurement->documents->firstWhere('document_type_id', $type->id);

            if ($document === null) {
                continue;
            }

            if ($document->signedUploads->isNotEmpty()) {
                return 'Tervalidasi';
            }

            $hasDraft = true;
        }

        return $hasDraft ? 'Draft' : 'Belum dilengkapi';
    }

    protected function planningStageState(Procurement $procurement): string
    {
        if ($procurement->planning_approval_state === PlanningApprovalState::Disetujui) {
            return 'done';
        }

        if ($procurement->proposal_state === ProposalState::Disetujui) {
            return 'active';
        }

        return 'pending';
    }

    protected function executionStageState(Procurement $procurement): string
    {
        if ($procurement->finance_submitted_at !== null || $procurement->execution_approval_state === PlanningApprovalState::Disetujui) {
            return 'done';
        }

        if ($procurement->planning_approval_state === PlanningApprovalState::Disetujui) {
            return 'active';
        }

        return 'pending';
    }

    protected function handoverStageState(Procurement $procurement): string
    {
        if ($procurement->handover_approval_state === PlanningApprovalState::Disetujui) {
            return 'done';
        }

        if ($procurement->finance_submitted_at !== null) {
            return 'active';
        }

        return 'pending';
    }

    protected function paymentStageState(Procurement $procurement): string
    {
        if ($procurement->completed_at !== null || $procurement->payment_approval_state === PaymentApprovalState::Disetujui) {
            return 'done';
        }

        if ($procurement->handover_approval_state === PlanningApprovalState::Disetujui) {
            return 'active';
        }

        return 'pending';
    }

    protected function approvalLabel(?PlanningApprovalState $state): string
    {
        return match ($state) {
            PlanningApprovalState::MenungguPersetujuan => 'Menunggu Persetujuan',
            PlanningApprovalState::Ditolak => 'Dikembalikan / Revisi',
            PlanningApprovalState::Disetujui => 'Disetujui',
            default => 'Belum Diajukan',
        };
    }

    protected function paymentApprovalLabel(?PaymentApprovalState $state, bool $completed): string
    {
        if ($completed || $state === PaymentApprovalState::Disetujui) {
            return 'Lunas / Selesai';
        }

        return $state?->label() ?? 'Belum Diajukan';
    }
}
