<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReservationRequest;
use App\Http\Requests\UpdateReservationRequest;
use App\Models\Motorbike;
use App\Models\Reservation;
use App\Services\AvailabilityService;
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

        return redirect()
            ->route('reservas.index')
            ->with('status', $this->confirmationMessage($reservation));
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

        $this->reservations->cancel($reserva);

        return redirect()
            ->route('reservas.index')
            ->with('status', 'Reserva cancelada correctamente.');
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
