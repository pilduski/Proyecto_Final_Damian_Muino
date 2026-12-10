@extends('layouts.app')

@section('title', 'Inicio · Motos para disfrutar')

@section('hero')
    <section class="hero">
        <div class="container">
            <h1>Motos para disfrutar</h1>
            <p>Tandas de motocross los fines de semana para nuestros pilotos. Adrenalina, motos preparadas y buenos ratos.</p>
            @auth
                <a href="{{ route('reservas.create') }}" class="btn btn-orange">Reservar una tanda</a>
            @else
                <a href="{{ route('register') }}" class="btn btn-orange">Crea tu cuenta y reserva</a>
            @endauth
        </div>
    </section>
@endsection

@section('content')
    <h2>La pista</h2>
    <p class="text-muted" style="max-width:720px">
        En <strong>Motos para disfrutar</strong> ofrecemos tandas con motos de cross guiadas los
        <strong>sábados y domingos</strong> en turnos de <strong>10:00, 11:00, 12:00 y 13:00</strong>.
        Cada turno admite un máximo de {{ config('motocross.max_per_slot') }} pilotos para garantizar
        seguridad y atención personalizada.
    </p>

    @php $video = config('motocross.home_video'); @endphp
    @if (! empty($video['youtube_id']))
        {{-- Vídeo de YouTube en bucle y sin sonido (youtube-nocookie). Solo se carga con consentimiento. --}}
        <h2 class="mt-2">La pista en vídeo</h2>
        <div class="video-loop" id="home-video" data-title="{{ $video['title'] }}"
             data-video-src="https://www.youtube-nocookie.com/embed/{{ $video['youtube_id'] }}?autoplay=1&mute=1&loop=1&playlist={{ $video['youtube_id'] }}&controls=0&modestbranding=1&rel=0&playsinline=1">
            <div class="video-loop__consent">
                <p>Este vídeo se carga desde YouTube, que recibe tu IP y puede guardar datos en tu navegador.</p>
                <button type="button" class="btn btn-orange btn-sm" id="home-video-ok">Ver el vídeo</button>
                <a href="{{ route('cookies') }}">Más información</a>
            </div>
        </div>
        <p class="video-credit">Vídeo: <a href="https://www.youtube.com/watch?v={{ $video['youtube_id'] }}" target="_blank" rel="noopener">{{ $video['title'] }}</a>, de {{ $video['author'] }} (YouTube).</p>
    @endif

    <h2 class="mt-2">Algunas de nuestras motos</h2>
    @if ($motorbikes->isEmpty())
        <p class="empty">Todavía no hay motos publicadas.</p>
    @else
        <div class="grid grid-3">
            @foreach ($motorbikes as $motorbike)
                <div class="card">
                    <img src="{{ $motorbike->photo_url }}" alt="Moto {{ $motorbike->name }}">
                    <div class="card-body">
                        <h3>{{ $motorbike->name }}</h3>
                        <p class="muted">{{ $motorbike->model ?? 'Modelo no especificado' }}</p>
                        <span class="badge badge-ok">Disponible</span>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Descarga de la app --}}
    <section class="app-promo mt-2">
        <div class="app-promo__text">
            <span class="app-promo__badge">App para Android</span>
            <h2>Descarga nuestra app</h2>
            <p>Reserva tus tandas desde el móvil: consulta la disponibilidad
               de cada turno, elige tu moto y gestiona tus reservas estés donde estés.</p>
            <ul class="app-features">
                <li>Reserva en segundos</li>
                <li>Tus reservas, siempre contigo</li>
                <li>Disponibilidad de motos en tiempo real</li>
                <li>Avisos de confirmación</li>
            </ul>
            <div class="store-badges">
                {{-- El botón solo sale si la APK está publicada. --}}
                @if (file_exists(public_path('downloads/motos-app.apk')))
                    <a href="{{ asset('downloads/motos-app.apk') }}" class="btn btn-orange">Descargar APK</a>
                @else
                    <span class="btn btn-ghost" aria-disabled="true">App Android: próximamente</span>
                @endif
            </div>
            <p class="help">App de demostración del proyecto académico. No está publicada en Google Play.</p>
        </div>

        <div class="app-promo__phone">
            <div class="phone">
                <span class="phone__notch"></span>
                <div class="phone__screen">
                    <div class="phone__appbar">Mis reservas</div>
                    <div class="phone__card">
                        <strong>Sáb 06/06 · 10:00</strong>
                        <span>Rayo · <em>Pagado</em></span>
                    </div>
                    <div class="phone__card">
                        <strong>Dom 07/06 · 12:00</strong>
                        <span>Centella · <em>Señal 20%</em></span>
                    </div>
                    <div class="phone__card phone__card--ghost">
                        <strong>Sáb 13/06 · 11:00</strong>
                        <span>Avispa · <em>Pagado</em></span>
                    </div>
                    <span class="phone__fab">+</span>
                </div>
            </div>
        </div>
    </section>

    <div class="text-center mt-2">
        <a href="{{ route('servicios') }}" class="btn btn-ghost">Ver servicios y precios</a>
    </div>
@endsection

@push('scripts')
<script>
(() => {
    const box = document.getElementById('home-video');
    if (!box) return;
    const load = () => {
        if (box.querySelector('iframe')) return;
        const f = document.createElement('iframe');
        f.src = box.dataset.videoSrc;
        f.title = box.dataset.title;
        f.tabIndex = -1;
        f.allow = 'autoplay; encrypted-media; picture-in-picture';
        f.referrerPolicy = 'strict-origin-when-cross-origin';
        box.replaceChildren(f);
    };
    document.getElementById('home-video-ok').addEventListener('click', () => motosConsent.set('si'));
    document.addEventListener('consent-change', e => { if (e.detail === 'si') load(); });
    if (motosConsent.get() === 'si') load();
})();
</script>
@endpush

