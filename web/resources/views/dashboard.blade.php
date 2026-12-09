@extends('layouts.app')

@section('title', 'Mi panel · Motos para disfrutar')

@section('content')
    <div class="page-head">
        <h1>Hola, {{ auth()->user()->name }}</h1>
        <a href="{{ route('reservas.create') }}" class="btn btn-orange">+ Nueva reserva</a>
    </div>

    <div class="panel">
        <h2>Tus próximas reservas</h2>
        @if ($upcoming->isEmpty())
            <p class="empty">No tienes reservas futuras. ¡Anímate a reservar una tanda!</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Fecha</th><th>Hora</th><th>Moto</th><th>Pago</th><th>Estado</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($upcoming as $r)
                            <tr>
                                <td>{{ $r->reservation_date->format('d/m/Y') }}</td>
                                <td>{{ $r->reservation_time }}</td>
                                <td>{{ $r->motorbike?->name ?? '—' }}</td>
                                <td>{{ number_format((float) $r->payment_amount, 2, ',', '.') }} €
                                    <span class="text-muted">({{ $r->payment_type === 'full' ? 'total' : '20%' }})</span>
                                </td>
                                <td><span class="badge {{ $r->payment_status_badge }}">{{ $r->payment_status_label }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-2"><a href="{{ route('reservas.index') }}" class="btn btn-ghost btn-sm">Gestionar mis reservas</a></p>
        @endif
    </div>
@endsection
