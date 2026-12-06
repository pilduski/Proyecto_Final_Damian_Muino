@extends('layouts.app')

@section('title', 'Entrar · Motos para disfrutar')

@section('content')
    <div class="panel" style="max-width:440px;margin:0 auto">
        <h1>Iniciar sesión</h1>

        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="form-group @error('email') field-error @enderror">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>
                @error('email') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            <div class="form-group @error('password') field-error @enderror">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" required>
                @error('password') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label style="font-weight:400">
                    <input type="checkbox" name="remember" style="width:auto"> Recordarme
                </label>
            </div>

            <button type="submit" class="btn btn-orange">Entrar</button>
        </form>

        <p class="mt-2 text-muted">
            ¿No tienes cuenta? <a href="{{ route('register') }}">Regístrate aquí</a>.
        </p>
    </div>
@endsection
