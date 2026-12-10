<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        // Descripción e imagen por defecto para buscadores y al compartir el enlace.
        $defaultDesc = 'Pista de motocross "Motos para disfrutar": reserva online tus tandas con motos de cross los sábados y domingos. Elige moto, turno y paga online.';
        $ogImage = asset('images/og-motos.jpg');
    @endphp

    <title>@yield('title', 'Motos para disfrutar')</title>
    <meta name="description" content="@yield('meta_description', $defaultDesc)">
    <link rel="canonical" href="{{ url()->current() }}">

    {{-- Open Graph --}}
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Motos para disfrutar">
    <meta property="og:title" content="@yield('og_title', 'Motos para disfrutar — tandas de motocross')">
    <meta property="og:description" content="@yield('meta_description', $defaultDesc)">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:secure_url" content="{{ $ogImage }}">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Motos para disfrutar">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:locale" content="es_ES">

    {{-- Twitter Card --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('og_title', 'Motos para disfrutar — tandas de motocross')">
    <meta name="twitter:description" content="@yield('meta_description', $defaultDesc)">
    <meta name="twitter:image" content="{{ $ogImage }}">

    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='18' fill='%23FF6F00'/><text x='50' y='72' font-family='Arial' font-weight='bold' font-size='64' text-anchor='middle' fill='%231A1A1A'>M</text></svg>">

    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('head')
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <a href="{{ route('home') }}" class="brand">Motos para disfrutar</a>
            <div class="nav-links">
                <a href="{{ route('home') }}">Inicio</a>
                <a href="{{ route('servicios') }}">Servicios</a>
                <a href="{{ route('ubicacion') }}">Ubicación</a>
                <a href="{{ route('calendario') }}">Calendario</a>
                <a href="{{ route('contacto') }}">Contacto</a>

                @auth
                    <a href="{{ route('reservas.index') }}">Mis reservas</a>
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}">Panel admin</a>
                    @endif
                    <span class="nav-user">Hola, {{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}" style="display:inline">
                        @csrf
                        <button type="submit" class="btn-link">Salir</button>
                    </form>
                @else
                    <a href="{{ route('login') }}">Entrar</a>
                    <a href="{{ route('register') }}" class="btn btn-orange btn-sm">Registrarse</a>
                @endauth
            </div>
        </div>
    </nav>

    <main>
        @hasSection('hero')
            @yield('hero')
        @endif

        <div class="container section">
            {{-- Mensajes y errores de validación --}}
            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert-error">
                    <strong>Revisa los siguientes datos:</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <strong>Motos para disfrutar</strong> — Pista de motocross · Tandas los fines de semana.<br>
            <span class="text-muted">Proyecto académico. {{ config('motocross.payment_driver') === 'stripe' ? 'Los pagos son de prueba (Stripe en modo pruebas), sin cobros reales.' : 'Los pagos son simulados.' }}</span><br>
            <span class="footer-links">
                <a href="{{ route('aviso-legal') }}">Aviso legal</a> ·
                <a href="{{ route('privacidad') }}">Privacidad</a> ·
                <a href="{{ route('cookies') }}">Cookies</a> ·
                <a href="{{ route('contacto') }}">Contacto</a>
            </span>
        </div>
    </footer>

    {{-- Aviso de cookies. El vídeo de YouTube solo se carga si se acepta; rechazar cuesta lo mismo. --}}
    <div id="cookie-note" class="cookie-note" role="region" aria-label="Aviso de cookies" hidden>
        <span>Usamos cookies técnicas, necesarias para iniciar sesión y enviar formularios. La portada tiene además un vídeo de YouTube, que solo se carga si lo aceptas. <a href="{{ route('cookies') }}">Más información</a></span>
        <span class="cookie-note__buttons">
            <button type="button" class="btn btn-ghost btn-sm" data-consent="no">Rechazar</button>
            <button type="button" class="btn btn-ghost btn-sm" data-consent="si">Aceptar vídeo</button>
        </span>
    </div>
    <script>
    // Consentimiento para YouTube, guardado en este navegador (consent-youtube: si / no).
    window.motosConsent = {
        get() { try { return localStorage.getItem('consent-youtube'); } catch { return null; } },
        set(value) {
            try { localStorage.setItem('consent-youtube', value); } catch {}
            document.getElementById('cookie-note').hidden = true;
            document.dispatchEvent(new CustomEvent('consent-change', { detail: value }));
        },
    };
    (() => {
        const note = document.getElementById('cookie-note');
        note.querySelectorAll('[data-consent]').forEach(b => b.addEventListener('click', () => motosConsent.set(b.dataset.consent)));
        if (!motosConsent.get()) note.hidden = false;
    })();
    </script>
    @if (\App\Services\Chatbot\ChatbotService::isAvailable())
        @include('partials.chatbot')
    @endif
    @stack('scripts')
</body>
</html>
