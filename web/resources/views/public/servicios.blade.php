@extends('layouts.app')

@section('title', 'Servicios · Motos para disfrutar')

@section('content')
    <h1>Servicios y precios</h1>

    <div class="grid grid-2 mt-2">
        <div class="panel">
            <h2>Tandas de motocross</h2>
            <p>Tanda guiada con moto de cross de aproximadamente una hora, adaptada al nivel del piloto.</p>
            <p class="price-tag">{{ number_format($price, 2, ',', '.') }} €</p>
            <p class="text-muted">Por tanda y piloto.</p>
        </div>

        <div class="panel">
            <h2>Turnos disponibles</h2>
            <p>Solo <strong>sábados y domingos</strong>:</p>
            <p>
                @foreach ($slotTimes as $time)
                    <span class="badge badge-info">{{ $time }}</span>
                @endforeach
            </p>
            <p class="text-muted">Máximo {{ $maxPerSlot }} pilotos por turno.</p>
        </div>
    </div>

    <div class="panel">
        <h2>Formas de pago</h2>
        <ul>
            <li><strong>Señal del {{ $depositPercent }}%</strong>: reservas pagando solo
                {{ number_format($price * $depositPercent / 100, 2, ',', '.') }} € y abonas el resto en la pista.</li>
            <li><strong>Pago total</strong>: abonas los {{ number_format($price, 2, ',', '.') }} € completos al reservar.</li>
        </ul>
        <p class="text-muted">
            El pago se procesa mediante una pasarela <em>simulada</em> (proyecto académico). No se cobra dinero real.
        </p>
    </div>

    @guest
        <div class="text-center">
            <a href="{{ route('register') }}" class="btn btn-orange">Regístrate para reservar</a>
        </div>
    @else
        <div class="text-center">
            <a href="{{ route('reservas.create') }}" class="btn btn-orange">Reservar ahora</a>
        </div>
    @endguest
@endsection
