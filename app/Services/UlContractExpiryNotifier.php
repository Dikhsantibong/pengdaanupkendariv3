<?php

namespace App\Services;

use App\Enums\PlanningApprovalState;
use App\Enums\StatusCategory;
use App\Enums\SystemStatus;
use App\Enums\UserRole;
use App\Models\Procurement;
use App\Models\User;
use App\Notifications\ContractExpiringNotification;
use App\Support\NotificationFeed;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Shared contract-expiry logic and deduplicated notification sender for
 * Manager UL and Pemantau UL (TL/Admin UL) accounts.
 */
class UlContractExpiryNotifier
{
    /**
     * Number of days before end date at which a contract is flagged as expiring soon.
     */
    public const WARNING_DAYS = 14;

    /**
     * Determine whether a procurement has reached contracted status (and is not cancelled).
     */
    public static function isContracted(Procurement $procurement): bool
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
    public static function applyContractedScope(Builder $query): Builder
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
     * Whole days remaining until the contract ends (negative once overdue).
     *
     * Returns null when the procurement is not contracted, already completed,
     * or has no contract period set.
     */
    public static function daysRemaining(Procurement $procurement, ?CarbonImmutable $today = null): ?int
    {
        if (! self::isContracted($procurement) || $procurement->completed_at !== null) {
            return null;
        }

        $endDate = $procurement->executionEndDate();

        if ($endDate === null) {
            return null;
        }

        $reference = ($today ?? CarbonImmutable::today())->startOfDay();

        return (int) round($reference->diffInDays($endDate->startOfDay(), false));
    }

    /**
     * Milestone bucket used to deduplicate expiry notifications.
     */
    public static function milestoneFor(int $daysRemaining): ?string
    {
        return match (true) {
            $daysRemaining < 0 => 'expired',
            $daysRemaining === 0 => 'h_0',
            $daysRemaining === 1 => 'h_1',
            $daysRemaining <= 3 => 'h_3',
            $daysRemaining <= 7 => 'h_7',
            $daysRemaining <= self::WARNING_DAYS => 'h_14',
            default => null,
        };
    }

    /**
     * Send deduplicated expiring-contract notifications for one UL user.
     */
    public function notifyForUser(User $user, ?CarbonImmutable $today = null): int
    {
        if (! $user->is_active || ! in_array($user->role, [UserRole::ManagerUl, UserRole::PemantauUl], true)) {
            return 0;
        }

        $unitIds = $user->monitoredTargetUnitIds();

        if ($unitIds === []) {
            return 0;
        }

        $reference = ($today ?? CarbonImmutable::today())->startOfDay();

        $procurements = self::applyContractedScope(
            Procurement::query()->forTargetUnitIds($unitIds),
        )
            ->whereNull('completed_at')
            ->whereNotNull('execution_start_date')
            ->whereNotNull('execution_duration_days')
            ->with('progressStatus')
            ->get();

        if ($procurements->isEmpty()) {
            return 0;
        }

        $sentKeys = $this->existingNotificationKeys($user);
        $sent = 0;

        foreach ($procurements as $procurement) {
            $daysRemaining = self::daysRemaining($procurement, $reference);

            if ($daysRemaining === null || $daysRemaining > self::WARNING_DAYS) {
                continue;
            }

            $milestone = self::milestoneFor($daysRemaining);
            $endDate = $procurement->executionEndDate();

            if ($milestone === null || $endDate === null) {
                continue;
            }

            $endDateKey = $endDate->toDateString();
            $dedupeKey = "{$procurement->id}|{$endDateKey}|{$milestone}";

            if (isset($sentKeys[$dedupeKey])) {
                continue;
            }

            $formattedDate = $endDate->locale('id')->translatedFormat('d M Y');
            [$title, $message] = $this->buildMessage($procurement, $daysRemaining, $formattedDate);

            $user->notify(new ContractExpiringNotification(
                procurement: $procurement,
                endDate: $endDateKey,
                daysRemaining: $daysRemaining,
                milestone: $milestone,
                title: $title,
                message: $message,
            ));

            $sentKeys[$dedupeKey] = true;
            $sent++;
        }

        if ($sent > 0) {
            NotificationFeed::broadcast($user);
        }

        return $sent;
    }

    /**
     * Send deduplicated expiring-contract notifications to every active Manager UL
     * and Pemantau UL account.
     */
    public function notifyAllUlUsers(?CarbonImmutable $today = null): int
    {
        $total = 0;

        $users = User::query()
            ->active()
            ->withRole([UserRole::ManagerUl, UserRole::PemantauUl])
            ->get();

        foreach ($users as $user) {
            $total += $this->notifyForUser($user, $today);
        }

        return $total;
    }

    /**
     * Build a deduplication lookup map from existing notifications of this type.
     *
     * @return array<string, bool>
     */
    protected function existingNotificationKeys(User $user): array
    {
        $keys = [];

        $existing = DatabaseNotification::query()
            ->where('notifiable_type', $user->getMorphClass())
            ->where('notifiable_id', $user->getKey())
            ->where('type', ContractExpiringNotification::class)
            ->get(['data']);

        foreach ($existing as $notification) {
            $data = $notification->data;
            $procurementId = $data['procurement_id'] ?? null;
            $endDate = $data['end_date'] ?? null;
            $milestone = $data['milestone'] ?? null;

            if ($procurementId !== null && is_string($endDate) && is_string($milestone)) {
                $keys["{$procurementId}|{$endDate}|{$milestone}"] = true;
            }
        }

        return $keys;
    }

    /**
     * @return array{0: string, 1: string}
     */
    protected function buildMessage(Procurement $procurement, int $daysRemaining, string $formattedDate): array
    {
        if ($daysRemaining < 0) {
            $overdueDays = abs($daysRemaining);

            return [
                'Kontrak Melewati Tanggal Berakhir',
                "Kontrak {$procurement->number} ({$procurement->name}) telah melewati tanggal berakhir {$overdueDays} hari ({$formattedDate}).",
            ];
        }

        if ($daysRemaining === 0) {
            return [
                'Kontrak Berakhir Hari Ini',
                "Kontrak {$procurement->number} ({$procurement->name}) berakhir hari ini ({$formattedDate}).",
            ];
        }

        return [
            'Kontrak Akan Berakhir',
            "Kontrak {$procurement->number} ({$procurement->name}) tersisa {$daysRemaining} hari lagi (berakhir {$formattedDate}).",
        ];
    }
}
