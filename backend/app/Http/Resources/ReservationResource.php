<?php

namespace App\Http\Resources;

use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Reservation
 */
class ReservationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'gear_id' => $this->gear_id,
            'gear_name' => $this->gear->name,
            'renter_name' => $this->renter_name,
            'quantity' => $this->quantity,
            'pickup_at' => $this->pickup_at->toIso8601String(),
            'return_at' => $this->return_at->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'can_cancel' => $this->canBeCancelled(),
        ];
    }
}
