<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        // Descripción e imagen por defecto para SEO y para las previsualizaciones
        // al compartir (WhatsApp, Facebook, Telegram, LinkedIn, X...).
        $defaultDesc = 'Pista de motocross "Motos para disfrutar": reserva online tus tandas con motos de cross los sábados y domingos. Elige moto, turno y paga online.';
        $ogImage = asset('images/og-motos.jpg');
    @endphp

    <title>@yield('title', 'Motos para disfrutar')</title>
    <meta name="description" content="@yield('meta_description', $defaultDesc)">
    <link rel="canonical" href="{{ url()->current() }}">

    {{-- Open Graph (WhatsApp, Facebook, Telegram, LinkedIn...) --}}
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

    {{-- Twitter / X Card --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('og_title', 'Motos para disfrutar — tandas de motocross')">
    <meta name="twitter:description" content="@yield('meta_description', $defaultDesc)">
    <meta name="twitter:image" content="{{ $ogImage }}">

    {{-- Favicon (emoji de moto, sin archivo externo) --}}
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🏍️</text></svg>">

    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('head')
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <a href="{{ route('home') }}" class="brand">🏍️ Motos para disfrutar</a>
            <div class="nav-links">
                <a href="{{ route('home') }}">Inicio</a>
                <a href="{{ route('servicios') }}">Servicios</a>
                <a href="{{ route('ubicacion') }}">Ubicación</a>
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
            {{-- Mensajes flash y errores de validación --}}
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
            <span class="text-muted">Proyecto académico. Los pagos son simulados.</span><br>
            <span class="footer-links">
                <a href="{{ route('aviso-legal') }}">Aviso legal</a> ·
                <a href="{{ route('privacidad') }}">Privacidad</a> ·
                <a href="{{ route('cookies') }}">Cookies</a> ·
                <a href="{{ route('contacto') }}">Contacto</a>
            </span>
        </div>
    </footer>

    {{-- Aviso informativo: solo hay cookies técnicas, así que no bloquea nada. --}}
    <div id="cookie-note" class="cookie-note" role="region" aria-label="Aviso de cookies" hidden>
        <span>Solo usamos cookies técnicas, necesarias para iniciar sesión y enviar formularios. Sin análisis ni publicidad. <a href="{{ route('cookies') }}">Más información</a></span>
        <button type="button" class="btn btn-orange btn-sm" id="cookie-ok">Entendido</button>
    </div>
    <script>
    (() => {
        const note = document.getElementById('cookie-note');
        let seen = false;
        try { seen = localStorage.getItem('cookie-note') === '1'; } catch {}
        if (seen) return;
        note.hidden = false;
        document.getElementById('cookie-ok').addEventListener('click', () => {
            note.hidden = true;
            try { localStorage.setItem('cookie-note', '1'); } catch {}
        });
    })();
    </script>
    @if (\App\Services\Chatbot\ChatbotService::isAvailable())
        @include('partials.chatbot')
    @endif
    @stack('scripts')
</body>
</html>
