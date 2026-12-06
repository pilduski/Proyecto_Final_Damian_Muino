@extends('layouts.app')

@section('title', 'Reservas (admin) · Motos para disfrutar')

@section('content')
    <div class="page-head">
        <h1>Reservas</h1>
        <div class="row-actions">
            <a href="{{ route('admin.reservas.index') }}"
               class="btn btn-sm {{ $showAll ? 'btn-ghost' : 'btn-orange' }}">Solo futuras</a>
            <a href="{{ route('admin.reservas.index', ['all' => 1]) }}"
               class="btn btn-sm {{ $showAll ? 'btn-orange' : 'btn-ghost' }}">Todas</a>
        </div>
    </div>

    <div class="panel table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th><th>Piloto</th><th>Fecha</th><th>Hora</th><th>Moto</th>
                    <th>Pago</th><th>Estado</th><th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reservations as $r)
                    <tr>
                        <td>{{ $r->id }}</td>
                        <td>{{ $r->user?->name ?? '—' }}<br><span class="text-muted">{{ $r->user?->email }}</span></td>
                        <td>{{ $r->reservation_date->format('d/m/Y') }}</td>
                        <td>{{ $r->reservation_time }}</td>
                        <td>{{ $r->motorbike?->name ?? '—' }}</td>
                        <td>{{ number_format((float) $r->payment_amount, 2, ',', '.') }} €
                            <span class="badge badge-info">{{ $r->payment_type === 'full' ? 'Total' : '20%' }}</span></td>
                        <td><span class="badge {{ $r->payment_status_badge }}">{{ $r->payment_status_label }}</span></td>
                        <td>
                            <div class="row-actions">
                                <a href="{{ route('admin.reservas.show', $r) }}" class="btn btn-ghost btn-sm">Ver</a>
                                <a href="{{ route('admin.reservas.edit', $r) }}" class="btn btn-ghost btn-sm">Editar</a>
                                <form method="POST" action="{{ route('admin.reservas.destroy', $r) }}"
                                      onsubmit="return confirm('¿Eliminar esta reserva?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-danger btn-sm">Eliminar</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty">No hay reservas para mostrar.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $reservations->links('pagination.simple') }}
@endsection
