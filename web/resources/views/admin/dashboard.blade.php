@extends('layouts.app')

@section('title', 'Panel admin · Motos para disfrutar')

@section('content')
    <h1>Panel de administración</h1>

    <div class="grid grid-3 mt-2">
        <div class="panel stat"><div class="num">{{ $totalMotorbikes }}</div><div class="label">Motos</div></div>
        <div class="panel stat"><div class="num">{{ $brokenMotorbikes }}</div><div class="label">Motos averiadas</div></div>
        <div class="panel stat"><div class="num">{{ $upcomingReservations }}</div><div class="label">Reservas futuras</div></div>
        <div class="panel stat"><div class="num">{{ $totalUsers }}</div><div class="label">Usuarios</div></div>
        <div class="panel stat"><div class="num">{{ $blockedUsers }}</div><div class="label">Bloqueados</div></div>
        <div class="panel stat"><div class="num">{{ $notifications }}</div><div class="label">Avisos enviados</div></div>
    </div>

    <div class="grid grid-3 mt-2">
        <div class="panel">
            <h2>Motos</h2>
            <p>Da de alta, edita o marca como averiadas las motos de la pista.</p>
            <a href="{{ route('admin.motos.index') }}" class="btn">Gestionar motos</a>
        </div>
        <div class="panel">
            <h2>Reservas</h2>
            <p>Consulta y gestiona todas las reservas de los pilotos.</p>
            <a href="{{ route('admin.reservas.index') }}" class="btn">Gestionar reservas</a>
        </div>
        <div class="panel">
            <h2>Usuarios</h2>
            <p>Bloquea el acceso, cambia contraseñas o asigna roles.</p>
            <a href="{{ route('admin.usuarios.index') }}" class="btn">Gestionar usuarios</a>
        </div>
    </div>
@endsection
