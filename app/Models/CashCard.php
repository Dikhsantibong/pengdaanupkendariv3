<?php

namespace App\Models;

use App\Enums\CashCardState;
use App\Enums\UlGroup;
use App\Enums\UserRole;
use Carbon\CarbonImmutable;
use Database\Factories\CashCardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A cash card: a small spend raised by a pengusul UL for its UL (Central)
 * or one of its plants.
 *
 * @property int $id
 * @property string|null $number
 * @property string $title
 * @property UlGroup $ul_group
 * @property string $location
 * @property int|null $period_year
 * @property int|null $period_month
 * @property string $value
 * @property string|null $volume Null when the card has a Rincian Pekerjaan.
 * @property string|null $unit_of_measure Null when the card has a Rincian Pekerjaan.
 * @property CashCardState $state
 * @property int $proposed_by
 * @property int|null $manager_id
 * @property CarbonImmutable|null $submitted_at
 * @property int|null $manager_decided_by
 * @property CarbonImmutable|null $manager_decided_at
 * @property string|null $manager_note
 * @property int|null $finance_pic_id
 * @property string|null $prk_number
 * @property string|null $prk_description
 * @property string|null $coa_code
 * @property string|null $coa_description
 * @property int|null $finance_submitted_by
 * @property CarbonImmutable|null $finance_submitted_at
 * @property string|null $finance_return_note
 * @property int|null $processed_by
 * @property CarbonImmutable|null $processed_at
 * @property int|null $returned_by
 * @property CarbonImmutable|null $returned_at
 * @property string|null $returned_from
 * @property string|null $return_note
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $proposer
 * @property-read User|null $manager
 * @property-read User|null $managerDecider
 * @property-read User|null $financePic
 * @property-read User|null $financeSubmitter
 * @property-read User|null $processor
 * @property-read User|null $returner
 * @property-read Collection<int, CashCardItem> $items
 */
#[Fillable(['title', 'location', 'period_year', 'period_month', 'value', 'volume', 'unit_of_measure'])]
class CashCard extends Model
{
    /** @use HasFactory<CashCardFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'state' => 'draft',
    ];

    /**
     * Its Rincian Pekerjaan, in order: group headings and work items.
     *
     * @return HasMany<CashCardItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(CashCardItem::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Who raised it.
     *
     * @return BelongsTo<User, $this>
     */
    public function proposer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by')->withTrashed();
    }

    /**
     * The Manager UL who approves it.
     *
     * @return BelongsTo<User, $this>
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id')->withTrashed();
    }

    /**
     * Who decided it for the UL.
     *
     * @return BelongsTo<User, $this>
     */
    public function managerDecider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_decided_by')->withTrashed();
    }

    /**
     * The PIC Keuangan who gives it its PRK and COA.
     *
     * @return BelongsTo<User, $this>
     */
    public function financePic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finance_pic_id')->withTrashed();
    }

    /**
     * Who submitted it to TL Keuangan.
     *
     * @return BelongsTo<User, $this>
     */
    public function financeSubmitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finance_submitted_by')->withTrashed();
    }

    /**
     * Who processed it at TL Keuangan.
     *
     * @return BelongsTo<User, $this>
     */
    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by')->withTrashed();
    }

    /**
     * The period it is for, as "Desember 2026"; null for a card raised
     * before periods were asked.
     */
    public function periodLabel(): ?string
    {
        if ($this->period_year === null || $this->period_month === null) {
            return null;
        }

        return CarbonImmutable::create($this->period_year, $this->period_month, 1)?->translatedFormat('F Y');
    }

    /**
     * The years a cash card's period can be picked from: last year to next
     * year.
     *
     * @return list<int>
     */
    public static function periodYears(): array
    {
        $year = (int) now()->format('Y');

        return range($year - 1, $year + 1);
    }

    /**
     * Who last handed it back to the pengusul to be fixed.
     *
     * @return BelongsTo<User, $this>
     */
    public function returner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'returned_by')->withTrashed();
    }

    /**
     * Who the last hand-back went to: "pengusul" from the Manager UL,
     * "keuangan" from TL Keuangan; null when it never came back.
     */
    public function returnedTo(): ?string
    {
        return match ($this->returned_from) {
            null => null,
            CashCardState::MenungguManager->value => 'pengusul',
            default => 'keuangan',
        };
    }

    /**
     * The TL Keuangan who processes it: the team leader of its PIC
     * Keuangan, or the PIC itself when it leads no one above it.
     */
    public function financeLead(): ?User
    {
        $pic = $this->financePic;

        return $pic === null ? null : ($pic->teamLeader ?? $pic);
    }

    /**
     * The cash cards a user may see: their own, those of their UL for a
     * Manager UL, those given to them or their staff at Keuangan, every one
     * for the administrator.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdministrator()) {
            return $query;
        }

        return $query->where(function (Builder $builder) use ($user): void {
            $builder->where('proposed_by', $user->id)
                ->orWhere('manager_id', $user->id)
                ->orWhere('finance_pic_id', $user->id)
                // TL Keuangan follows the cards of the staff it leads.
                ->orWhereIn('finance_pic_id', User::query()->select('id')->where('team_leader_id', $user->id));

            // A Manager UL follows every card of its UL once raised.
            if ($user->role === UserRole::ManagerUl && $user->ul_group !== null) {
                $builder->orWhere(fn (Builder $ul) => $ul
                    ->where('ul_group', $user->ul_group->value)
                    ->where('state', '!=', CashCardState::Draft->value));
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ul_group' => UlGroup::class,
            'state' => CashCardState::class,
            'period_year' => 'integer',
            'period_month' => 'integer',
            'value' => 'decimal:2',
            'volume' => 'decimal:2',
            'submitted_at' => 'datetime',
            'manager_decided_at' => 'datetime',
            'finance_submitted_at' => 'datetime',
            'processed_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }
}
