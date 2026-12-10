@extends('layouts.app')

@section('title', 'Calendario · Motos para disfrutar')

@section('content')
    <h1>Calendario de ocupación</h1>
    <p class="text-muted" style="max-width:720px">
        Plazas libres en cada turno de los próximos fines de semana. Cada turno admite {{ $max_per_slot }} pilotos.
        Pulsa en Reservar para ir al formulario con el día y la hora ya puestos.
    </p>
    <p class="cal-legend">
        <span><i style="background:var(--ok)"></i>Con plazas</span>
        <span><i style="background:var(--yellow)"></i>Quedan pocas</span>
        <span><i style="background:var(--danger)"></i>Completo</span>
    </p>

    @if (empty($days))
        <p class="empty">No hay fines de semana abiertos ahora mismo.</p>
    @else
        <div class="cal-grid">
            @foreach ($days as $day)
                @php $date = \Illuminate\Support\Carbon::parse($day['date'])->locale('es'); @endphp
                <div class="cal-day">
                    <h3>{{ \Illuminate\Support\Str::ucfirst($date->isoFormat('dddd D [de] MMMM')) }}</h3>
                    @foreach ($day['slots'] as $slot)
                        @php
                            $pct = $max_per_slot > 0 ? min(100, round($slot['taken'] * 100 / $max_per_slot)) : 0;
                            $level = $slot['is_full'] ? 'is-full' : ($slot['free'] <= 2 ? 'is-mid' : '');
                        @endphp
                        <div class="cal-slot">
                            <strong>{{ $slot['time'] }}</strong>
                            <span class="cal-bar {{ $level }}" title="{{ $slot['taken'] }} de {{ $max_per_slot }} plazas ocupadas"><span style="width: {{ $pct }}%"></span></span>
                            @if ($slot['is_past'])
                                <span class="cal-state past">Cerrado</span>
                            @elseif ($slot['is_full'])
                                <span class="cal-state full">Completo</span>
                            @else
                                <span class="cal-state">{{ $slot['free'] }} {{ $slot['free'] === 1 ? 'libre' : 'libres' }} ·
                                    <a href="{{ route('reservas.create', ['date' => $day['date'], 'time' => $slot['time']]) }}">Reservar</a></span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    @endif
@endsection
