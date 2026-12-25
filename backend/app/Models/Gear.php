<?php

namespace App\Models;

use App\Enums\CleaningLevel;
use App\Enums\GearCategory;
use App\Enums\GearCondition;
use Database\Factories\GearFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A piece of hiking equipment available for rent.
 */
class Gear extends Model
{
    /** @use HasFactory<GearFactory> */
    use HasFactory;

    /** Gear is ready this many hours after its cleaning is done. */
    public const READY_AFTER_CLEANING_HOURS = 1;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'category',
        'brand',
        'daily_price',
        'stock',
        'condition',
        'description',
        'cleaning_level',
        'cleaning_done_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => GearCategory::class,
            'condition' => GearCondition::class,
            'daily_price' => 'integer',
            'stock' => 'integer',
            'cleaning_level' => CleaningLevel::class,
            'cleaning_done_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<Reservation, $this>
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /**
     * When the gear can be rented again after cleaning (null = never cleaned).
     */
    public function readyAt(): ?Carbon
    {
        return $this->cleaning_done_at?->copy()->addHours(self::READY_AFTER_CLEANING_HOURS);
    }

    /**
     * Units that stay free during the whole period.
     */
    public function remainingStock(Carbon $from, Carbon $until): int
    {
        // Active reservations that overlap the period.
        $overlapping = $this->reservations()
            ->whereNull('cancelled_at')
            ->where('pickup_at', '<', $until)
            ->where('return_at', '>', $from)
            ->get();

        // The number of units out only goes up at a pickup, so checking the start of the
        // period and every pickup inside it is enough to find the busiest moment.
        $busiest = $overlapping->pluck('pickup_at')
            ->filter(fn (Carbon $pickup) => $pickup->gt($from))
            ->push($from)
            ->max(fn (Carbon $moment) => $overlapping
                ->filter(fn (Reservation $r) => $r->pickup_at->lte($moment) && $r->return_at->gt($moment))
                ->sum('quantity'));

        return max($this->stock - $busiest, 0);
    }

    /**
     * Filter by a case-insensitive keyword on name or brand.
     *
     * @param  Builder<Gear>  $query
     */
    public function scopeSearch(Builder $query, ?string $keyword): void
    {
        if (blank($keyword)) {
            return;
        }

        $query->where(function (Builder $query) use ($keyword) {
            $query->where('name', 'like', "%{$keyword}%")
                ->orWhere('brand', 'like', "%{$keyword}%");
        });
    }

    /**
     * @param  Builder<Gear>  $query
     */
    public function scopeOfCategory(Builder $query, ?string $category): void
    {
        if (blank($category)) {
            return;
        }

        $query->where('category', $category);
    }
}
