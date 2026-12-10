<?php

namespace App\Http\Controllers;

use App\Mail\ContactMessage;
use App\Models\Motorbike;
use App\Services\AvailabilityService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Páginas públicas de la web.
 */
class HomeController extends Controller
{
    public function index(): View
    {
        // Algunas motos operativas para la portada.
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

    /** Calendario de ocupación de los próximos fines de semana. */
    public function calendario(AvailabilityService $availability): View
    {
        return view('public.calendario', $availability->calendar());
    }

    /** Vuelta de Stripe cuando se pagó desde la app. */
    public function appPago(string $estado): View
    {
        return view('public.app-pago', ['completado' => $estado === 'completado']);
    }

    public function contacto(): View
    {
        return view('public.contacto');
    }

    /**
     * Formulario de contacto al buzón reservas@exileware.com.
     * El campo "web" está oculto: si viene relleno es un bot.
     */
    public function contactoEnviar(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email:rfc', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'web' => ['nullable', 'max:0'],
            'privacy' => ['accepted'],
        ], [
            'web.max' => 'No se ha podido enviar el mensaje.',
            'privacy.accepted' => 'Para enviar el mensaje tienes que aceptar la política de privacidad.',
        ]);

        try {
            Mail::to((string) config('motocross.contact_email'))
                ->send(new ContactMessage(strip_tags($data['name']), $data['email'], strip_tags($data['message'])));
        } catch (\Throwable $e) {
            Log::error('[EMAIL] No se pudo enviar el formulario de contacto', ['error' => $e->getMessage()]);

            return back()->withInput()->withErrors([
                'message' => 'No hemos podido enviar tu mensaje. Inténtalo más tarde o escríbenos a '.config('motocross.contact_email').'.',
            ]);
        }

        return redirect()->route('contacto')->with('status', 'Mensaje enviado. Te responderemos lo antes posible a '.$data['email'].'.');
    }
}
