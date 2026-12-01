<?php

namespace App\Http\Controllers;

use App\Enums\ActivityType;
use App\Enums\StatusCategory;
use App\Http\Resources\ProcurementResource;
use App\Models\Procurement;
use App\Models\ProcurementActivity;
use App\Models\User;
use App\Services\ProcurementService;
use App\Support\MasterDataOptions;
use App\Support\ProcurementFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Standalone archive board for procurements that were cancelled ("Batal") or
 * deleted (soft-deleted / archived), kept separate from the active list.
 */
class ProcurementArchiveController extends Controller
{
    public function __construct(protected ProcurementService $procurements) {}

    /**
     * Show cancelled and soft-deleted procurements the user may see.
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Procurement::class);

        /** @var User $user */
        $user = $request->user();
        $requestedTab = $request->string('tab')->value();
        $tab = in_array($requestedTab, ['all', 'cancelled', 'deleted'], true) ? $requestedTab : 'all';

        $cancelledQuery = ProcurementFilters::apply(
            Procurement::query()
                ->visibleTo($user)
                ->whereHas('progressStatus', fn (Builder $query) => $query->where('category', StatusCategory::Batal->value)),
            $request,
        );

        $deletedQuery = ProcurementFilters::apply(
            Procurement::onlyTrashed()->visibleTo($user),
            $request,
        );

        $allQuery = ProcurementFilters::apply(
            Procurement::withTrashed()
                ->visibleTo($user)
                ->where(fn (Builder $query) => $query
                    ->whereNotNull('deleted_at')
                    ->orWhereHas('progressStatus', fn (Builder $status) => $status->where('category', StatusCategory::Batal->value))),
            $request,
        );

        $cancelledCount = (clone $cancelledQuery)->count();
        $deletedCount = (clone $deletedQuery)->count();
        $counts = [
            'all' => $cancelledCount + $deletedCount,
            'cancelled' => $cancelledCount,
            'deleted' => $deletedCount,
        ];

        $activeQuery = match ($tab) {
            'cancelled' => $cancelledQuery,
            'deleted' => $deletedQuery,
            default => $allQuery,
        };

        $rows = $activeQuery
            ->with([
                'workDirector',
                'targetUnit',
                'targetUnits',
                'progressStatus',
                'procurementMethod',
                'budgetSource',
                'contractType',
                'selectionMethod',
                'planner',
                'executor',
                'partnerCandidates',
                'activities' => fn ($query) => $query
                    ->where('type', ActivityType::StatusDiubah->value)
                    ->latest('id'),
            ])
            ->orderByRaw('COALESCE(deleted_at, updated_at) DESC')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(function (Procurement $procurement) use ($request, $user): array {
                $isCancelled = $procurement->progressStatus->category === StatusCategory::Batal;

                /** @var ProcurementActivity|null $cancelActivity */
                $cancelActivity = $isCancelled
                    ? ($procurement->activities->first(fn (ProcurementActivity $activity): bool => ($activity->meta['to'] ?? null) === $procurement->progressStatus->name)
                        ?? $procurement->activities->first())
                    : null;

                return [
                    ...(new ProcurementResource($procurement))->resolve($request),
                    'is_deleted' => $procurement->trashed(),
                    'deleted_at' => $procurement->deleted_at?->toDateTimeString(),
                    'cancelled_at' => $isCancelled
                        ? ($cancelActivity?->created_at?->toDateTimeString() ?? $procurement->updated_at?->toDateTimeString())
                        : null,
                    'cancellation_note' => $isCancelled
                        ? ($cancelActivity?->meta['note'] ?? null)
                        : null,
                    'can_restore' => $procurement->trashed() && $user->can('delete', $procurement),
                    'can_uncancel' => ! $procurement->trashed() && $isCancelled && $user->can('updateStatus', $procurement),
                ];
            });

        return Inertia::render('procurements/archived', [
            'tab' => $tab,
            'counts' => $counts,
            'procurements' => $rows,
            'filters' => ProcurementFilters::current($request),
            'options' => MasterDataOptions::forFilters(),
        ]);
    }

    /**
     * Restore a soft-deleted procurement back to the active list.
     */
    public function restore(Request $request, Procurement $procurement): RedirectResponse
    {
        $this->authorize('delete', $procurement);

        if ($procurement->trashed()) {
            $procurement->restore();

            $this->procurements->recordActivity(
                $procurement,
                $request->user(),
                ActivityType::Diperbarui,
                'Pengadaan dipulihkan dari arsip.',
            );

            Inertia::flash('toast', [
                'type' => 'success',
                'message' => "Pengadaan {$procurement->number} berhasil dipulihkan.",
            ]);
        }

        return back();
    }
}
