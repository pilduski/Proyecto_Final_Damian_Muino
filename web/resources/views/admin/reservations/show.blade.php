@extends('layouts.app')

@section('title', 'Reserva #'.$reservation->id.' · Admin')

@section('content')
    <div class="page-head">
        <h1>Reserva #{{ $reservation->id }}</h1>
        <a href="{{ route('admin.reservas.index') }}" class="btn btn-ghost">Volver</a>
    </div>

    <div class="grid grid-2">
        <div class="panel">
            <h2>Datos</h2>
            <p><strong>Piloto:</strong> {{ $reservation->user?->name }} ({{ $reservation->user?->email }})</p>
            <p><strong>Teléfono:</strong> {{ $reservation->user?->phone ?? '—' }}</p>
            <p><strong>Fecha:</strong> {{ $reservation->reservation_date->format('d/m/Y') }}</p>
            <p><strong>Hora:</strong> {{ $reservation->reservation_time }}</p>
            <p><strong>Moto:</strong> {{ $reservation->motorbike?->name ?? '—' }}</p>
            <p><strong>Comentarios:</strong> {{ $reservation->comments ?? '—' }}</p>
            <p><strong>Total tanda:</strong> {{ number_format((float) $reservation->total_price, 2, ',', '.') }} €</p>
            <p><strong>Pagado:</strong> {{ number_format((float) $reservation->payment_amount, 2, ',', '.') }} €
                ({{ $reservation->payment_type === 'full' ? 'pago total' : 'señal 20%' }})</p>
            <p><strong>Estado del pago:</strong> <span class="badge {{ $reservation->payment_status_badge }}">{{ $reservation->payment_status_label }}</span></p>
        </div>

        <div class="panel">
            <h2>Pagos simulados</h2>
            @forelse ($reservation->payments as $p)
                <p class="mb-2">
                    <span class="badge badge-info">{{ $p->status }}</span>
                    {{ number_format((float) $p->amount, 2, ',', '.') }} {{ $p->currency }}<br>
                    <span class="text-muted">Ref: {{ $p->transaction_reference }} · {{ $p->provider }}</span>
                </p>
            @empty
                <p class="text-muted">Sin pagos registrados.</p>
            @endforelse

            <h2 class="mt-2">Avisos simulados</h2>
            @forelse ($reservation->notificationLogs as $n)
                <p class="mb-2">
                    <span class="badge {{ $n->status === 'mock_sent' ? 'badge-ok' : 'badge-broken' }}">
                        {{ $n->channel === 'email' ? '✉️ Email' : '💬 WhatsApp' }} · {{ $n->status }}
                    </span><br>
                    <span class="text-muted">A: {{ $n->recipient }}</span>
                </p>
            @empty
                <p class="text-muted">Sin avisos registrados.</p>
            @endforelse
        </div>
    </div>
@endsection
