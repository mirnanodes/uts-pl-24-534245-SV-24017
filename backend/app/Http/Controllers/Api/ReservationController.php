<?php

namespace App\Http\Controllers\Api;

use App\Enums\GearCondition;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReservationRequest;
use App\Http\Resources\ReservationResource;
use App\Models\Gear;
use App\Models\Reservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class ReservationController extends Controller
{
    private const MAX_LISTED = 100;

    /**
     * GET /api/reservations: the newest reservations first.
     */
    public function index(): AnonymousResourceCollection
    {
        return ReservationResource::collection(
            Reservation::with('gear')->latest('id')->limit(self::MAX_LISTED)->get()
        );
    }

    /**
     * POST /api/reservations
     */
    public function store(ReservationRequest $request): JsonResponse
    {
        $data = $request->validated();
        // The browser sends its own time zone; the database always stores UTC.
        $data['pickup_at'] = Carbon::parse($data['pickup_at'])->utc();
        $data['return_at'] = Carbon::parse($data['return_at'])->utc();

        $reservation = DB::transaction(function () use ($data) {
            // Lock the gear so two requests at once cannot both take the last unit.
            $gear = Gear::lockForUpdate()->findOrFail($data['gear_id']);

            $this->ensureCanBeReserved($gear, $data);

            return $gear->reservations()->create($data);
        });

        Log::info('Reservasi baru disimpan', [
            'event' => 'reservation.created',
            'user_id' => $request->user()?->id,
            'reservation_id' => $reservation->id,
            'gear_id' => $reservation->gear_id,
        ]);

        return ReservationResource::make($reservation)
            ->additional(['message' => 'Reservasi berhasil disimpan.'])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * PATCH /api/reservations/{reservation}/cancel
     */
    public function cancel(Request $request, Reservation $reservation): JsonResponse|ReservationResource
    {
        if (! $reservation->canBeCancelled()) {
            return response()->json([
                'message' => $reservation->cancelled_at
                    ? 'Reservasi ini sudah dibatalkan.'
                    : 'Tidak bisa dibatalkan, waktu ambil kurang dari '.Reservation::CANCEL_LIMIT_HOURS.' jam lagi.',
            ], Response::HTTP_CONFLICT);
        }

        $reservation->cancelled_at = now();
        $reservation->save();

        Log::info('Reservasi dibatalkan', [
            'event' => 'reservation.cancelled',
            'user_id' => $request->user()?->id,
            'reservation_id' => $reservation->id,
        ]);

        return ReservationResource::make($reservation)
            ->additional(['message' => 'Reservasi dibatalkan.']);
    }

    /**
     * Check the business rules in docs/reservasi/PRD.md.
     *
     * @param  array<string, mixed>  $data
     */
    private function ensureCanBeReserved(Gear $gear, array $data): void
    {
        if ($gear->condition !== GearCondition::Good) {
            throw ValidationException::withMessages([
                'gear_id' => 'Alat ini sedang tidak bisa disewa karena kondisinya '.strtolower($gear->condition->label()).'.',
            ]);
        }

        if ($gear->readyAt()?->gt($data['pickup_at'])) {
            throw ValidationException::withMessages([
                'pickup_at' => 'Alat masih dibersihkan dan belum siap di waktu ambil itu.',
            ]);
        }

        $remaining = $gear->remainingStock($data['pickup_at'], $data['return_at']);

        if ($data['quantity'] > $remaining) {
            throw ValidationException::withMessages([
                'quantity' => "Stok tidak cukup, sisa {$remaining} di waktu itu.",
            ]);
        }
    }
}
