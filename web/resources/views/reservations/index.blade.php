@extends('layouts.app')

@section('title', 'Mis reservas · Motos para disfrutar')

@section('content')
    <div class="page-head">
        <h1>Mis reservas</h1>
        <a href="{{ route('reservas.create') }}" class="btn btn-orange">+ Nueva reserva</a>
    </div>

    <p class="text-muted">Solo se muestran las reservas <strong>futuras</strong>, ordenadas de la más próxima a la más lejana.</p>

    @if ($reservations->isEmpty())
        <div class="panel"><p class="empty">No tienes reservas futuras.</p></div>
    @else
        <div class="table-wrap panel">
            <table>
                <thead>
                    <tr>
                        <th>Fecha</th><th>Hora</th><th>Moto</th><th>Comentarios</th>
                        <th>Pago</th><th>Confirmaciones</th><th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($reservations as $r)
                        <tr>
                            <td>{{ $r->reservation_date->format('d/m/Y') }}</td>
                            <td>{{ $r->reservation_time }}</td>
                            <td>{{ $r->motorbike?->name ?? '—' }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($r->comments, 40) ?: '—' }}</td>
                            <td>
                                {{ number_format((float) $r->payment_amount, 2, ',', '.') }} €<br>
                                <span class="badge badge-info">{{ $r->payment_type === 'full' ? 'Total' : 'Señal 20%' }}</span>
                                <span class="badge {{ $r->payment_status_badge }}">{{ $r->payment_status_label }}</span>
                                @if ($r->isAwaitingPayment())
                                    <div class="help">Reservada hasta las {{ $r->payment_expires_at->format('H:i') }}</div>
                                @endif
                            </td>
                            <td>
                                <span title="Email" class="badge {{ $r->confirmation_email_sent ? 'badge-ok' : 'badge-broken' }}">✉️</span>
                                <span title="WhatsApp" class="badge {{ $r->confirmation_whatsapp_sent ? 'badge-ok' : 'badge-broken' }}">💬</span>
                            </td>
                            <td>
                                <div class="row-actions">
                                    @if ($r->isAwaitingPayment())
                                        <a href="{{ route('reservas.pagar', $r) }}" class="btn btn-orange btn-sm">Pagar ahora</a>
                                    @endif
                                    <a href="{{ route('reservas.edit', $r) }}" class="btn btn-ghost btn-sm">Editar</a>
                                    <form method="POST" action="{{ route('reservas.destroy', $r) }}"
                                          onsubmit="return confirm('{{ $r->payment_status === 'paid' ? '¿Seguro que quieres cancelar esta reserva? Se te devolverá lo pagado.' : '¿Seguro que quieres cancelar esta reserva?' }}')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Cancelar</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
