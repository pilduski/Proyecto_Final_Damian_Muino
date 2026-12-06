<?php

namespace App\Http\Controllers\Api;

use App\Http\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReservationRequest;
use App\Http\Requests\UpdateReservationRequest;
use App\Http\Resources\ReservationResource;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    use ApiResponses;

    public function __construct(private readonly ReservationService $reservations) {}

    /**
     * GET /api/reservations
     * Usuario normal: solo sus reservas futuras. Admin: todas las futuras.
     * Siempre ordenadas de más próxima a más lejana.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Reservation::with(['motorbike', 'payment', 'user'])->upcoming();

        if (! $request->user()->isAdmin()) {
            $query->where('user_id', $request->user()->id);
        }

        return $this->ok(ReservationResource::collection($query->get()));
    }

    /** GET /api/reservations/{reservation} */
    public function show(Request $request, Reservation $reservation): JsonResponse
    {
        $this->authorize('view', $reservation);

        $reservation->load(['motorbike', 'payment', 'user']);

        return $this->ok(new ReservationResource($reservation));
    }

    /** POST /api/reservations */
    public function store(StoreReservationRequest $request): JsonResponse
    {
        $reservation = $this->reservations->create($request->user(), $request->validated());

        return $this->ok(
            new ReservationResource($reservation),
            'Reserva creada correctamente',
            201,
        );
    }

    /** PUT/PATCH /api/reservations/{reservation} */
    public function update(UpdateReservationRequest $request, Reservation $reservation): JsonResponse
    {
        $this->authorize('update', $reservation);

        $reservation = $this->reservations->update($reservation, $request->validated());

        return $this->ok(new ReservationResource($reservation), 'Reserva actualizada');
    }

    /** DELETE /api/reservations/{reservation} */
    public function destroy(Request $request, Reservation $reservation): JsonResponse
    {
        $this->authorize('delete', $reservation);

        $this->reservations->cancel($reservation);

        return $this->ok(null, 'Reserva eliminada');
    }
}
