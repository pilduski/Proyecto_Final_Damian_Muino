@extends('layouts.app')

@section('title', 'Registro · Motos para disfrutar')

@section('content')
    <div class="panel" style="max-width:480px;margin:0 auto">
        <h1>Crear cuenta</h1>

        <form method="POST" action="{{ route('register') }}">
            @csrf
            <div class="form-group @error('name') field-error @enderror">
                <label for="name">Nombre</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus>
                @error('name') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            <div class="form-group @error('email') field-error @enderror">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required>
                @error('email') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            <div class="form-group @error('phone') field-error @enderror">
                <label for="phone">Teléfono (opcional)</label>
                <input type="text" id="phone" name="phone" value="{{ old('phone') }}" placeholder="600123456">
                @error('phone') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            <div class="form-group @error('password') field-error @enderror">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" required>
                @error('password') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label for="password_confirmation">Repite la contraseña</label>
                <input type="password" id="password_confirmation" name="password_confirmation" required>
            </div>

            <div class="form-group @error('privacy') field-error @enderror">
                <label class="consent">
                    <input type="checkbox" name="privacy" value="1" @checked(old('privacy')) required>
                    <span>He leído y acepto la <a href="{{ route('privacidad') }}" target="_blank">política de privacidad</a>. Tengo 14 años o más.</span>
                </label>
                @error('privacy') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            <button type="submit" class="btn btn-orange">Registrarme</button>
        </form>

        <p class="mt-2 text-muted">
            ¿Ya tienes cuenta? <a href="{{ route('login') }}">Inicia sesión</a>.
        </p>
    </div>
@endsection
