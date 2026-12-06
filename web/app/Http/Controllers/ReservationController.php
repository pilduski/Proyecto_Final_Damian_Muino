<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReservationRequest;
use App\Http\Requests\UpdateReservationRequest;
use App\Models\Motorbike;
use App\Models\Reservation;
use App\Services\AvailabilityService;
use App\Services\Payment\StripePaymentService;
use App\Services\ReservationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Reservas desde el navegador (panel del usuario).
 * Toda la lógica de negocio vive en ReservationService.
 */
class ReservationController extends Controller
{
    public function __construct(private readonly ReservationService $reservations) {}

    /** Listado de las reservas FUTURAS del usuario (más próximas primero). */
    public function index(Request $request): View
    {
        Reservation::releaseExpiredHolds();

        $reservations = Reservation::with(['motorbike', 'payment'])
            ->where('user_id', $request->user()->id)
            ->upcoming()
            ->get();

        return view('reservations.index', compact('reservations'));
    }

    /** Formulario de nueva reserva. */
    public function create(): View
    {
        return view('reservations.create', $this->formData());
    }

    public function store(StoreReservationRequest $request): RedirectResponse
    {
        $reservation = $this->reservations->create($request->user(), $request->validated());

        if ($this->reservations->usesStripe()) {
            return $this->goToCheckout($reservation);
        }

        return redirect()
            ->route('reservas.index')
            ->with('status', $this->confirmationMessage($reservation));
    }

    /** Botón "Pagar ahora" de una reserva pendiente. */
    public function pay(Reservation $reserva): RedirectResponse
    {
        $this->authorize('update', $reserva);

        return $this->goToCheckout($reserva);
    }

    /** Stripe devuelve aquí al piloto después de pagar. */
    public function paymentCompleted(Request $request, StripePaymentService $stripe): RedirectResponse
    {
        $sessionId = (string) $request->query('session_id', '');
        $payment = null;

        try {
            $session = $stripe->retrieveSession($sessionId);
            $payment = $stripe->paymentForSession($session);
            abort_unless($payment && (int) $payment->reservation()->withTrashed()->value('user_id') === (int) $request->user()->id, 404);
            // El webhook es quien manda, pero si aún no ha llegado lo adelantamos (es idempotente).
            $this->reservations->confirmStripePayment($payment, $session);
        } catch (\Stripe\Exception\ApiErrorException) {
            abort(404);
        }

        return redirect()->route('reservas.index')->with('status', $payment->fresh()->status === 'paid'
            ? 'Pago recibido. Tu reserva está confirmada y te hemos enviado el email y el WhatsApp (simulados).'
            : 'Estamos confirmando tu pago con Stripe. En unos segundos verás la reserva como pagada.');
    }

    /** El piloto canceló en la página de Stripe: la reserva sigue pendiente un rato. */
    public function paymentCancelled(Reservation $reserva): RedirectResponse
    {
        $this->authorize('update', $reserva);

        return redirect()->route('reservas.index')->with('status', sprintf(
            'No se ha completado el pago. Tu moto queda reservada hasta las %s: pulsa "Pagar ahora" para terminar.',
            optional($reserva->payment_expires_at)->format('H:i') ?? '—',
        ));
    }

    private function goToCheckout(Reservation $reservation): RedirectResponse
    {
        try {
            return redirect()->away($this->reservations->checkoutUrl($reservation));
        } catch (\Stripe\Exception\ApiErrorException $e) {
            report($e);

            return redirect()->route('reservas.index')->withErrors([
                'payment_type' => 'No hemos podido abrir la página de pago. Inténtalo de nuevo con "Pagar ahora".',
            ]);
        }
    }

    /** Formulario de edición. */
    public function edit(Reservation $reserva): View
    {
        $this->authorize('update', $reserva);

        return view('reservations.edit', array_merge(
            $this->formData(),
            ['reservation' => $reserva->load('motorbike')],
        ));
    }

    public function update(UpdateReservationRequest $request, Reservation $reserva): RedirectResponse
    {
        $this->authorize('update', $reserva);

        $this->reservations->update($reserva, $request->validated());

        return redirect()
            ->route('reservas.index')
            ->with('status', 'Reserva actualizada correctamente.');
    }

    public function destroy(Reservation $reserva): RedirectResponse
    {
        $this->authorize('delete', $reserva);

        $refunded = $this->reservations->cancel($reserva);

        return redirect()
            ->route('reservas.index')
            ->with('status', $refunded
                ? 'Reserva cancelada. Te hemos devuelto el importe pagado a tu tarjeta.'
                : 'Reserva cancelada correctamente.');
    }

    /**
     * Disponibilidad de un turno para el formulario web (consumido por JS).
     * GET /reservas/disponibilidad?date=YYYY-MM-DD&time=HH:MM
     */
    public function availability(Request $request, AvailabilityService $availability): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date', 'date_format:Y-m-d'],
            'time' => ['required', Rule::in(config('motocross.slot_times'))],
            'ignore' => ['nullable', 'integer'],
        ]);

        $result = $availability->forSlot($validated['date'], $validated['time'], $validated['ignore'] ?? null);

        return response()->json([
            'free_slots' => $result['free_slots'],
            'is_full' => $result['is_full'],
            'weekday_valid' => $result['weekday_valid'],
            'available_motorbike_ids' => $result['available_motorbikes']->pluck('id'),
        ]);
    }

    /** Datos comunes para los formularios de crear/editar. */
    private function formData(): array
    {
        return [
            'motorbikes' => Motorbike::operational()->orderBy('name')->get(),
            'slotTimes' => config('motocross.slot_times'),
            'price' => (float) config('motocross.price'),
            'depositPercent' => (int) config('motocross.deposit_percent'),
            'maxAdvanceDays' => (int) config('motocross.max_advance_days'),
        ];
    }

    /** Mensaje de confirmación que resume el pago y los avisos simulados. */
    private function confirmationMessage(Reservation $reservation): string
    {
        return sprintf(
            'Reserva creada. Pago simulado de %.2f €%s. Se han enviado (de forma simulada) el email y el WhatsApp de confirmación.',
            (float) $reservation->payment_amount,
            $reservation->payment_type === 'full' ? ' (pago total)' : ' (señal del 20%)',
        );
    }
}
