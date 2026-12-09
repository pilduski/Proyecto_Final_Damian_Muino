<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

/**
 * Aviso legal, privacidad y cookies. Los textos usan la configuración real
 * (pasarela de pago, motor del asistente, sesión) para no quedarse desfasados.
 */
class LegalController extends Controller
{
    public function avisoLegal(): View
    {
        return view('legal.aviso-legal', $this->data());
    }

    public function privacidad(): View
    {
        return view('legal.privacidad', $this->data());
    }

    public function cookies(): View
    {
        return view('legal.cookies', $this->data());
    }

    private function data(): array
    {
        return [
            'owner' => config('motocross.legal.owner'),
            'email' => config('motocross.contact_email'),
            'updated' => config('motocross.legal.updated'),
            'paymentDriver' => config('motocross.payment_driver'),
            'chatbotDriver' => config('chatbot.driver'),
            'sessionMinutes' => (int) config('session.lifetime'),
            'sessionCookie' => config('session.cookie'),
        ];
    }
}
