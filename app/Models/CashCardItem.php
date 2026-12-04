<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\CashCardItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A row of a cash card's Rincian Pekerjaan: a group heading, or a work item
 * with its own volume, unit and unit price.
 *
 * @property int $id
 * @property int $cash_card_id
 * @property int $sort_order
 * @property string $kind
 * @property string $description
 * @property string|null $volume
 * @property string|null $unit
 * @property string|null $unit_price
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read CashCard $cashCard
 */
#[Fillable(['sort_order', 'kind', 'description', 'volume', 'unit', 'unit_price'])]
class CashCardItem extends Model
{
    /** @use HasFactory<CashCardItemFactory> */
    use HasFactory;

    public const KIND_GROUP = 'group';

    public const KIND_ITEM = 'item';

    /**
     * The cash card it belongs to.
     *
     * @return BelongsTo<CashCard, $this>
     */
    public function cashCard(): BelongsTo
    {
        return $this->belongsTo(CashCard::class);
    }

    /**
     * Whether it is a work item, not a group heading.
     */
    public function isItem(): bool
    {
        return $this->kind === self::KIND_ITEM;
    }

    /**
     * The item's amount: volume times unit price; nothing for a heading.
     */
    public function amount(): float
    {
        return $this->isItem() ? (float) $this->volume * (float) $this->unit_price : 0.0;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'volume' => 'decimal:2',
            'unit_price' => 'decimal:2',
        ];
    }
}
