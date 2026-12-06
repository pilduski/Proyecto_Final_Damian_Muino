<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /** Panel del usuario: resumen y próximas reservas. */
    public function index(Request $request): View
    {
        $upcoming = Reservation::with(['motorbike', 'payment'])
            ->where('user_id', $request->user()->id)
            ->upcoming()
            ->get();

        return view('dashboard', [
            'upcoming' => $upcoming,
        ]);
    }
}
