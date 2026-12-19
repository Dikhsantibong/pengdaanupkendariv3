<?php

namespace App\Http\Controllers;

use App\Enums\PlanningApprovalState;
use App\Enums\StatusCategory;
use App\Enums\SystemStatus;
use App\Enums\UlGroup;
use App\Enums\UserRole;
use App\Models\Procurement;
use App\Models\ProcurementDocument;
use App\Models\ProcurementDocumentUpload;
use App\Models\TargetUnit;
use App\Models\User;
use App\Services\SignedDocumentStore;
use App\Support\MasterDataOptions;
use App\Support\UploadedFileType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Minimal UL procurement list for Manager UL and Pemantau UL (TL/Admin UL):
 * exposes only basic identity, whether the procurement is contracted, and
 * secure download links for signed contract documents.
 *
 * Granular progress statuses, stage pipelines, checklist progress, PICs,
 * financial values, and non-contract documents are strictly hidden.
 */
class UlMonitoringController extends Controller
{
    /**
     * Document type families considered contract documents eligible for download.
     *
     * @var list<string>
     */
    private const CONTRACT_DOCUMENT_FAMILIES = [
        'spk',
        'spk-pasal',
        'purchase-order',
        'lampiran-sp',
    ];

    public function __construct(
        protected SignedDocumentStore $signed,
    ) {}

    /**
     * Show the minimal UL-scoped procurement list with contracted status and downloads.
     */
    public function index(Request $request): Response
    {
        $access = $this->resolveAccess($request);
        $group = $access['group'];
        $unitIds = $access['unitIds'];
        $scopeLabel = $access['scopeLabel'];

        $base = fn (): Builder => Procurement::query()
            ->when($unitIds !== null, fn (Builder $query) => $query->forTargetUnitIds($unitIds));

        $summary = [
            'total' => $base()->count(),
            'contracted' => $this->applyContractedScope($base())->count(),
        ];

        $search = $request->string('search')->trim()->value() ?: null;
        $contractedOnly = $request->string('contracted')->value() === '1';

        $unitOptions = $this->unitOptionsForIds($unitIds);
        $allowedUnitIds = array_column($unitOptions, 'value');
        $requestedUnitId = $request->integer('target_unit_id') ?: null;
        $targetUnitId = $requestedUnitId !== null && in_array($requestedUnitId, $allowedUnitIds, true) ? $requestedUnitId : null;

        $contractFormats = MasterDataOptions::contractFormats();
        $allowedFormatIds = array_column($contractFormats, 'value');
        $requestedFormatId = $request->integer('contract_number_format_id') ?: null;
        $contractNumberFormatId = $requestedFormatId !== null && in_array($requestedFormatId, $allowedFormatIds, true) ? $requestedFormatId : null;

        $procurements = $base()
            ->with([
                'targetUnit',
                'targetUnits',
                'contractNumberFormat',
                'progressStatus',
                'documents.documentType',
                'documents.signedUploads',
            ])
            ->when($search !== null, fn (Builder $query) => $query->where(function (Builder $inner) use ($search): void {
                $inner->where('number', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            }))
            ->when($targetUnitId !== null, fn (Builder $query) => $query->where(function (Builder $inner) use ($targetUnitId): void {
                $inner->where('procurements.target_unit_id', $targetUnitId)
                    ->orWhereHas('targetUnits', fn (Builder $units) => $units->where('target_units.id', $targetUnitId));
            }))
            ->when($contractNumberFormatId !== null, fn (Builder $query) => $query->where('contract_number_format_id', $contractNumberFormatId))
            ->when($contractedOnly, fn (Builder $query) => $this->applyContractedScope($query))
            ->latest('procurements.id')
            ->paginate(15)
            ->withQueryString()
            ->through(function (Procurement $procurement): array {
                $isContracted = $this->isContracted($procurement);

                return [
                    'id' => $procurement->id,
                    'number' => $procurement->number,
                    'name' => $procurement->name,
                    'contract_format' => $procurement->contractNumberFormat?->code,
                    'target_units' => $procurement->targetUnitNames() ?: '—',
                    'is_contracted' => $isContracted,
                    'contract_files' => $isContracted ? $this->contractDocumentsFor($procurement) : [],
                ];
            });

        return Inertia::render('ul-monitoring/index', [
            'ulGroup' => $group === null ? null : [
                'value' => $group->value,
                'label' => $group->label(),
                'units' => array_column($unitOptions, 'label'),
            ],
            'scopeLabel' => $scopeLabel,
            'summary' => $summary,
            'procurements' => $procurements,
            'filters' => [
                'search' => $search,
                'target_unit_id' => $targetUnitId,
                'contract_number_format_id' => $contractNumberFormatId,
                'contracted' => $contractedOnly ? '1' : null,
                'ul_group' => $group?->value,
            ],
            'unitOptions' => $unitOptions,
            'contractFormats' => $contractFormats,
            'ulOptions' => $request->user()->isAdministrator() ? UlGroup::options() : [],
        ]);
    }

    /**
     * Download a signed contract file for a contracted procurement within the user's scope.
     */
    public function downloadContract(
        Request $request,
        Procurement $procurement,
        ProcurementDocumentUpload $upload,
    ): StreamedResponse {
        $access = $this->resolveAccess($request);

        if ($access['unitIds'] !== null) {
            abort_unless(
                Procurement::query()->forTargetUnitIds($access['unitIds'])->whereKey($procurement->id)->exists(),
                403,
            );
        }

        $procurement->loadMissing('progressStatus');
        abort_unless($this->isContracted($procurement), 403);

        $upload->loadMissing('document.documentType');
        $document = $upload->document;

        abort_unless($document !== null && $document->procurement_id === $procurement->id, 404);
        abort_unless(
            $document->documentType !== null
                && in_array($document->documentType->familyCode(), self::CONTRACT_DOCUMENT_FAMILIES, true),
            404,
        );

        return UploadedFileType::respond(
            $this->signed->disk(),
            $upload->path,
            $upload->file_name,
            $upload->mime,
            false,
        );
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
     * Determine whether a procurement has reached contracted status (and is not cancelled).
     */
    protected function isContracted(Procurement $procurement): bool
    {
        if ($procurement->progressStatus?->category === StatusCategory::Batal) {
            return false;
        }

        return $procurement->finance_submitted_at !== null
            || $procurement->completed_at !== null
            || $procurement->execution_approval_state === PlanningApprovalState::Disetujui
            || in_array(
                $procurement->progressStatus?->system_key,
                [SystemStatus::Terkontrak->value, SystemStatus::Selesai->value],
                true,
            );
    }

    /**
     * Narrow a procurement query to contracted (non-cancelled) records.
     *
     * @param  Builder<Procurement>  $query
     * @return Builder<Procurement>
     */
    protected function applyContractedScope(Builder $query): Builder
    {
        return $query
            ->where(function (Builder $notCancelled): void {
                $notCancelled->whereNull('progress_status_id')
                    ->orWhereHas('progressStatus', fn (Builder $status) => $status->where('category', '!=', StatusCategory::Batal->value));
            })
            ->where(function (Builder $contracted): void {
                $contracted->whereNotNull('finance_submitted_at')
                    ->orWhereNotNull('completed_at')
                    ->orWhere('execution_approval_state', PlanningApprovalState::Disetujui->value)
                    ->orWhereHas('progressStatus', fn (Builder $status) => $status->whereIn('system_key', [
                        SystemStatus::Terkontrak->value,
                        SystemStatus::Selesai->value,
                    ]));
            });
    }

    /**
     * Signed contract documents available for download on a contracted procurement.
     *
     * @return list<array{id: int, label: string, download_url: string}>
     */
    protected function contractDocumentsFor(Procurement $procurement): array
    {
        $order = array_flip(self::CONTRACT_DOCUMENT_FAMILIES);

        $documents = $procurement->documents
            ->filter(function (ProcurementDocument $document): bool {
                return $document->documentType !== null
                    && in_array($document->documentType->familyCode(), self::CONTRACT_DOCUMENT_FAMILIES, true)
                    && $document->signedUploads->isNotEmpty();
            })
            ->sortBy(fn (ProcurementDocument $document): int => $order[$document->documentType->familyCode()] ?? 999)
            ->values();

        $files = [];

        foreach ($documents as $document) {
            $uploads = $document->signedUploads->sortBy('id')->values();
            $baseLabel = $document->documentType->nameFor($procurement);
            $multiple = $uploads->count() > 1;

            foreach ($uploads as $index => $upload) {
                $files[] = [
                    'id' => (int) $upload->id,
                    'label' => $multiple ? "{$baseLabel} (".($index + 1).')' : $baseLabel,
                    'download_url' => route('ul-monitoring.contract', [$procurement, $upload]),
                ];
            }
        }

        return $files;
    }
}
