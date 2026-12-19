<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Permission;
use App\Enums\UlGroup;
use App\Enums\UserRole;
use App\Services\AccessRights;
use App\Support\UserNidCatalog;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string|null $nid
 * @property string|null $email
 * @property UserRole $role
 * @property string|null $position
 * @property bool $is_active
 * @property UlGroup|null $ul_group
 * @property CarbonImmutable|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property CarbonImmutable|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 * @property-read int|null $planned_procurements_count
 * @property-read int|null $executed_procurements_count
 * @property int|null $work_director_id
 * @property int|null $team_leader_id
 * @property-read WorkDirector|null $workDirector
 * @property-read User|null $teamLeader
 * @property-read Collection<int, TargetUnit> $monitoredTargetUnits
 */
#[Fillable(['name', 'nid', 'email', 'password', 'role', 'position', 'work_director_id', 'team_leader_id', 'ul_group', 'is_active'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, SoftDeletes, TwoFactorAuthenticatable;

    /**
     * The division the user works in, named by its Direksi Pekerjaan.
     *
     * A proposer's proposals go to this Direksi Pekerjaan for approval; a
     * user with the Direksi Pekerjaan role approves the proposals of it.
     *
     * @return BelongsTo<WorkDirector, $this>
     */
    public function workDirector(): BelongsTo
    {
        return $this->belongsTo(WorkDirector::class)->withTrashed();
    }

    /**
     * The team leader who first approves this user's work proposals.
     *
     * @return BelongsTo<User, $this>
     */
    public function teamLeader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'team_leader_id')->withTrashed();
    }

    /**
     * The staff whose work proposals this user approves as team leader.
     *
     * @return HasMany<User, $this>
     */
    public function teamMembers(): HasMany
    {
        return $this->hasMany(User::class, 'team_leader_id');
    }

    /**
     * Whether anybody reports to this user as their team leader.
     */
    public function leadsTeam(): bool
    {
        return $this->teamMembers()->exists();
    }

    /**
     * The team leader a staff member's position points at: "Staf Energi
     * Primer" answers to the active "TL Energi Primer" of the same division.
     *
     * Every staff proposal is decided by its TL before its Direksi Pekerjaan,
     * so a staff account left without one is linked to it by position.
     */
    public function teamLeaderByPosition(): ?self
    {
        $position = trim((string) $this->position);

        if ($this->work_director_id === null || ! str_starts_with(strtolower($position), 'staf ')) {
            return null;
        }

        $team = trim(substr($position, 5));

        return self::query()
            ->active()
            ->where('work_director_id', $this->work_director_id)
            ->whereKeyNot($this->id ?? 0)
            ->whereRaw('lower(trim(position)) = ?', [strtolower('tl '.$team)])
            ->first();
    }

    /**
     * Link a staff account left without a team leader to the TL its
     * position names, whenever the account is saved.
     */
    protected static function booted(): void
    {
        static::saving(function (self $user): void {
            if ($user->nid !== null) {
                $user->nid = UserNidCatalog::normalizeNid($user->nid);
            }

            if ($user->team_leader_id === null && $user->is_active !== false) {
                $user->team_leader_id = $user->teamLeaderByPosition()?->id;
            }
        });
    }

    /**
     * The procurements this user plans.
     *
     * @return HasMany<Procurement, $this>
     */
    public function plannedProcurements(): HasMany
    {
        return $this->hasMany(Procurement::class, 'planner_id');
    }

    /**
     * The procurements this user executes.
     *
     * @return HasMany<Procurement, $this>
     */
    public function executedProcurements(): HasMany
    {
        return $this->hasMany(Procurement::class, 'executor_id');
    }

    /**
     * Determine whether the user manages the system configuration.
     */
    public function isAdministrator(): bool
    {
        return $this->role === UserRole::Administrator;
    }

    /**
     * Determine whether the user holds a right set on the access screen.
     */
    public function hasPermission(Permission $permission): bool
    {
        return AccessRights::allows($this, $permission);
    }

    /**
     * Whether the user may propose work: a Direksi Pekerjaan (Asman) only when
     * they also lead a team, as TL K3 and TL Lingkungan do.
     */
    public function mayProposeWork(): bool
    {
        return $this->hasPermission(Permission::ProposeWork)
            && ($this->role !== UserRole::DireksiPekerjaan || $this->leadsTeam());
    }

    /**
     * The division (Direksi Pekerjaan) this user belongs to, directly or
     * through their team leader.
     */
    public function divisionId(): ?int
    {
        return $this->work_director_id ?? $this->teamLeader?->work_director_id;
    }

    /**
     * The target units (pembangkit) tagged to a Pemantau UL account.
     *
     * @return BelongsToMany<TargetUnit, $this>
     */
    public function monitoredTargetUnits(): BelongsToMany
    {
        return $this->belongsToMany(TargetUnit::class, 'target_unit_user')
            ->withTrashed()
            ->withTimestamps()
            ->orderBy('sort_order')
            ->orderBy('name');
    }

    /**
     * Target unit IDs this user is allowed to monitor on `/pantau-ul`.
     *
     * Manager UL reviews every plant under their UL group. Pemantau UL
     * (TL/Admin UL) only sees the exact plants tagged via `target_unit_user`
     * (fail-closed if none are tagged).
     *
     * @return list<int>
     */
    public function monitoredTargetUnitIds(): array
    {
        if ($this->role === UserRole::ManagerUl) {
            return $this->ul_group?->targetUnitIds() ?? [];
        }

        if ($this->role === UserRole::PemantauUl) {
            return $this->monitoredTargetUnits()
                ->pluck('target_units.id')
                ->map(fn (mixed $id): int => (int) $id)
                ->values()
                ->all();
        }

        return [];
    }

    /**
     * The UL whose cash cards the user works on: the one a Manager UL leads,
     * or, for a pengusul UL, the one of the Manager UL above them.
     */
    public function cashCardGroup(): ?UlGroup
    {
        return match ($this->role) {
            UserRole::ManagerUl => $this->ul_group,
            UserRole::PengusulUl => $this->teamLeader?->role === UserRole::ManagerUl ? $this->teamLeader->ul_group : null,
            default => null,
        };
    }

    /**
     * Determine whether the user oversees every procurement.
     */
    public function isSupervisor(): bool
    {
        return $this->role->isSupervisor();
    }

    /**
     * Limit the query to users holding one of the given roles.
     *
     * @param  Builder<static>  $query
     * @param  array<int, UserRole>  $roles
     * @return Builder<static>
     */
    public function scopeWithRole(Builder $query, array $roles): Builder
    {
        return $query->whereIn('role', array_map(fn (UserRole $role): string => $role->value, $roles));
    }

    /**
     * Limit the query to users who may still sign in.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'ul_group' => UlGroup::class,
        ];
    }
}
