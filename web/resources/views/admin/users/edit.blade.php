@extends('layouts.app')

@section('title', 'Editar usuario · Motos para disfrutar')

@section('content')
    <div class="page-head">
        <h1>Gestionar usuario</h1>
        <a href="{{ route('admin.usuarios.index') }}" class="btn btn-ghost btn-sm">← Volver al listado</a>
    </div>

    @php $isSelf = $user->id === auth()->id(); @endphp

    <div class="grid grid-2 mt-2">
        {{-- Columna izquierda: datos básicos + rol --}}
        <div class="panel">
            <h2>Datos y rol</h2>

            <form method="POST" action="{{ route('admin.usuarios.update', $user) }}">
                @csrf @method('PUT')

                <label>Nombre</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" class="input" required>

                <label>Email</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" class="input" required>

                <label>Teléfono</label>
                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="input">

                <label>Rol</label>
                <select name="role" class="input" @if ($isSelf) disabled @endif>
                    <option value="user"  @selected(old('role', $user->role) === 'user')>Usuario</option>
                    <option value="admin" @selected(old('role', $user->role) === 'admin')>Administrador</option>
                </select>
                @if ($isSelf)
                    {{-- Si el select está disabled no se envía; mandamos el actual --}}
                    <input type="hidden" name="role" value="{{ $user->role }}">
                    <p class="text-muted" style="font-size:.85em">No puedes cambiarte el rol a ti mismo.</p>
                @endif

                <button type="submit" class="btn btn-orange mt-2">Guardar cambios</button>
            </form>
        </div>

        {{-- Columna derecha: estado de la cuenta --}}
        <div class="panel">
            <h2>Estado de la cuenta</h2>

            @if ($user->isBlocked())
                <p>
                    <span class="badge badge-broken">Bloqueado</span>
                    @if ($user->blocked_at)
                        <span class="text-muted">desde el {{ $user->blocked_at->format('d/m/Y H:i') }}</span>
                    @endif
                </p>
                <p>El usuario no puede iniciar sesión ni usar la API.</p>

                @unless ($isSelf)
                    <form method="POST" action="{{ route('admin.usuarios.unblock', $user) }}">
                        @csrf
                        <button class="btn" style="background:#FFD600;color:#1A1A1A">Desbloquear</button>
                    </form>
                @endunless
            @else
                <p><span class="badge badge-ok">Activo</span> · puede entrar normalmente.</p>

                @unless ($isSelf)
                    <form method="POST" action="{{ route('admin.usuarios.block', $user) }}"
                          onsubmit="return confirm('¿Bloquear el acceso de {{ $user->name }}? Se cerrarán sus sesiones activas.')">
                        @csrf
                        <button class="btn btn-danger">Bloquear acceso</button>
                    </form>
                @endunless
            @endif

            @if ($isSelf)
                <p class="text-muted mt-2" style="font-size:.85em">No puedes bloquearte a ti mismo.</p>
            @endif

            <hr style="border:0;border-top:1px solid #444;margin:1.2em 0">

            <h2>Cambiar contraseña</h2>
            <p class="text-muted" style="font-size:.85em">El usuario podrá iniciar sesión inmediatamente con la nueva contraseña.</p>

            <form method="POST" action="{{ route('admin.usuarios.password', $user) }}">
                @csrf @method('PUT')

                <label>Nueva contraseña</label>
                <input type="password" name="password" class="input" autocomplete="new-password" required>

                <label>Confirmar contraseña</label>
                <input type="password" name="password_confirmation" class="input" autocomplete="new-password" required>

                <button type="submit" class="btn btn-orange mt-2">Cambiar contraseña</button>
            </form>

            @unless ($isSelf)
                <hr style="border:0;border-top:1px solid #444;margin:1.2em 0">

                <h2>Zona peligrosa</h2>
                <form method="POST" action="{{ route('admin.usuarios.destroy', $user) }}"
                      onsubmit="return confirm('¿Eliminar permanentemente a {{ $user->name }}? Esta acción no se puede deshacer.')">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger">Eliminar usuario</button>
                </form>
            @endunless
        </div>
    </div>
@endsection
