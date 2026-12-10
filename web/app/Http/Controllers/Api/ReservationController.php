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
        $resource = new ReservationResource($reservation);

        if ($this->reservations->usesStripe()) {
            try {
                $resource->withCheckoutUrl($this->reservations->checkoutUrl($reservation, fromApp: true));
            } catch (\Stripe\Exception\ApiErrorException $e) {
                // La reserva queda pendiente; la app puede pedir la URL otra vez con /checkout.
                report($e);
            }

            return $this->ok($resource, 'Reserva creada. Completa el pago para confirmarla.', 201);
        }

        return $this->ok($resource, 'Reserva creada correctamente', 201);
    }

    /** POST /api/reservations/{reservation}/checkout → URL de pago de Stripe. */
    public function checkout(Request $request, Reservation $reservation): JsonResponse
    {
        $this->authorize('update', $reservation);

        if (! $this->reservations->usesStripe()) {
            return $this->fail('El pago con Stripe no está activado.', null, 409);
        }

        try {
            $url = $this->reservations->checkoutUrl($reservation, fromApp: true);
        } catch (\Stripe\Exception\ApiErrorException $e) {
            report($e);

            return $this->fail('No se ha podido abrir la página de pago. Inténtalo de nuevo.', null, 502);
        }

        return $this->ok(['checkout_url' => $url, 'payment_expires_at' => $reservation->fresh()->payment_expires_at?->toIso8601String()]);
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

        $refunded = $this->reservations->cancel($reservation);

        return $this->ok(['refunded' => $refunded], $refunded ? 'Reserva eliminada y pago reembolsado' : 'Reserva eliminada');
    }
}
