@extends('layouts.app')

@section('title', 'Usuarios (admin) · Motos para disfrutar')

@section('content')
    <div class="page-head">
        <h1>Usuarios</h1>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-ghost btn-sm">← Volver al panel</a>
    </div>

    <form method="GET" action="{{ route('admin.usuarios.index') }}" class="panel filters">
        <div class="filter-row">
            <input type="text" name="q" value="{{ $filters['q'] ?? '' }}"
                   placeholder="Buscar por nombre o email…" class="input">

            <select name="role" class="input">
                <option value="">Cualquier rol</option>
                <option value="admin" @selected(($filters['role'] ?? '') === 'admin')>Solo administradores</option>
                <option value="user"  @selected(($filters['role'] ?? '') === 'user')>Solo usuarios</option>
            </select>

            <select name="status" class="input">
                <option value="">Cualquier estado</option>
                <option value="active"  @selected(($filters['status'] ?? '') === 'active')>Solo activos</option>
                <option value="blocked" @selected(($filters['status'] ?? '') === 'blocked')>Solo bloqueados</option>
            </select>

            <button type="submit" class="btn btn-orange btn-sm">Filtrar</button>
            <a href="{{ route('admin.usuarios.index') }}" class="btn btn-ghost btn-sm">Limpiar</a>
        </div>
    </form>

    <div class="panel table-wrap mt-2">
        <table>
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Email</th>
                    <th>Teléfono</th>
                    <th>Rol</th>
                    <th>Estado</th>
                    <th>Reservas</th>
                    <th>Alta</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td><strong>{{ $user->name }}</strong>@if ($user->id === auth()->id()) <span class="badge badge-ok" style="margin-left:6px">tú</span>@endif</td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->phone ?? '—' }}</td>
                        <td>
                            @if ($user->isAdmin())
                                <span class="badge" style="background:#FF6F00;color:#1A1A1A">Admin</span>
                            @else
                                <span class="badge">Usuario</span>
                            @endif
                        </td>
                        <td>
                            @if ($user->isBlocked())
                                <span class="badge badge-broken" title="Bloqueado el {{ optional($user->blocked_at)->format('d/m/Y H:i') }}">Bloqueado</span>
                            @else
                                <span class="badge badge-ok">Activo</span>
                            @endif
                        </td>
                        <td>{{ $user->reservations_count }}</td>
                        <td>{{ $user->created_at->format('d/m/Y') }}</td>
                        <td>
                            <div class="row-actions">
                                <a href="{{ route('admin.usuarios.edit', $user) }}" class="btn btn-ghost btn-sm">Gestionar</a>

                                @if ($user->id !== auth()->id())
                                    @if ($user->isBlocked())
                                        <form method="POST" action="{{ route('admin.usuarios.unblock', $user) }}">
                                            @csrf
                                            <button class="btn btn-sm" style="background:#FFD600;color:#1A1A1A">Desbloquear</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.usuarios.block', $user) }}"
                                              onsubmit="return confirm('¿Bloquear el acceso de {{ $user->name }}?')">
                                            @csrf
                                            <button class="btn btn-danger btn-sm">Bloquear</button>
                                        </form>
                                    @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty">No hay usuarios que coincidan con los filtros.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $users->links('pagination.simple') }}
@endsection
