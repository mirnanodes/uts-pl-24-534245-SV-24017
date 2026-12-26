<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A renter's booking of one gear for a period of time.
 */
class Reservation extends Model
{
    /** Cancelling is allowed until this many hours before pickup. */
    public const CANCEL_LIMIT_HOURS = 12;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'gear_id',
        'renter_name',
        'quantity',
        'pickup_at',
        'return_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'pickup_at' => 'datetime',
            'return_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Gear, $this>
     */
    public function gear(): BelongsTo
    {
        return $this->belongsTo(Gear::class);
    }

    public function canBeCancelled(): bool
    {
        return $this->cancelled_at === null
            && now()->lte($this->pickup_at->subHours(self::CANCEL_LIMIT_HOURS));
    }
}
