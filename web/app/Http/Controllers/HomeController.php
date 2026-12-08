<?php

namespace App\Http\Controllers;

use App\Models\Motorbike;
use Illuminate\Contracts\View\View;

/**
 * Web pública: páginas informativas de la pista de motocross.
 */
class HomeController extends Controller
{
    public function index(): View
    {
        // Mostramos algunas motos operativas como escaparate en la home.
        $motorbikes = Motorbike::operational()->orderBy('name')->take(6)->get();

        return view('public.home', compact('motorbikes'));
    }

    public function servicios(): View
    {
        return view('public.servicios', [
            'slotTimes' => config('motocross.slot_times'),
            'price' => config('motocross.price'),
            'depositPercent' => config('motocross.deposit_percent'),
            'maxPerSlot' => config('motocross.max_per_slot'),
        ]);
    }

    public function ubicacion(): View
    {
        return view('public.ubicacion', ['tracks' => config('motocross.public_tracks', [])]);
    }

    public function contacto(): View
    {
        return view('public.contacto');
    }
}
