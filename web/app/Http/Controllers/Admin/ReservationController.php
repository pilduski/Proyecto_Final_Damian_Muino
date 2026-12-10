<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateReservationRequest;
use App\Models\Motorbike;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Reservas de todos los pilotos, para el administrador.
 */
class ReservationController extends Controller
{
    public function __construct(private readonly ReservationService $reservations) {}

    /**
     * Listado de reservas futuras. Con ?all=1 salen también las pasadas.
     */
    public function index(Request $request): View
    {
        $showAll = $request->boolean('all');

        $query = Reservation::with(['motorbike', 'user', 'payment']);

        if ($showAll) {
            $query->orderBy('reservation_date', 'desc')->orderBy('reservation_time', 'desc');
        } else {
            $query->upcoming();
        }

        return view('admin.reservations.index', [
            'reservations' => $query->paginate(20)->withQueryString(),
            'showAll' => $showAll,
        ]);
    }

    public function show(Reservation $reserva): View
    {
        $reserva->load(['motorbike', 'user', 'payments', 'notificationLogs']);

        return view('admin.reservations.show', ['reservation' => $reserva]);
    }

    public function edit(Reservation $reserva): View
    {
        return view('admin.reservations.edit', [
            'reservation' => $reserva->load('motorbike'),
            'motorbikes' => Motorbike::operational()->orderBy('name')->get(),
            'slotTimes' => config('motocross.slot_times'),
        ]);
    }

    public function update(UpdateReservationRequest $request, Reservation $reserva): RedirectResponse
    {
        $this->reservations->update($reserva, $request->validated());

        return redirect()->route('admin.reservas.index')->with('status', 'Reserva actualizada.');
    }

    public function destroy(Reservation $reserva): RedirectResponse
    {
        $this->reservations->cancel($reserva);

        return redirect()->route('admin.reservas.index')->with('status', 'Reserva eliminada.');
    }
}
