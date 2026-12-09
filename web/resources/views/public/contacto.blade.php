@extends('layouts.app')

@section('title', 'Contacto · Motos para disfrutar')

@section('content')
    <h1>Contacto</h1>
    <div class="grid grid-2 mt-2">
        <div class="panel">
            <h2>Datos de contacto</h2>
            <p>
                📞 Teléfono: 600 000 000<br>
                ✉️ Email: <a href="mailto:{{ config('motocross.contact_email') }}">{{ config('motocross.contact_email') }}</a>
            </p>
            <p class="text-muted">
                Las confirmaciones de reserva te llegan por email. Para dudas rápidas tienes
                el asistente virtual (botón 💬 abajo a la derecha).
            </p>
        </div>
        <div class="panel">
            <h2>Escríbenos</h2>
            {{-- El mensaje llega por email al buzón del negocio. --}}
            <form method="POST" action="{{ route('contacto.enviar') }}">
                @csrf
                <div class="form-group @error('name') field-error @enderror">
                    <label for="c_name">Nombre</label>
                    <input type="text" id="c_name" name="name" value="{{ old('name', auth()->user()?->name) }}" maxlength="80" required placeholder="Tu nombre">
                    @error('name') <div class="error-text">{{ $message }}</div> @enderror
                </div>
                <div class="form-group @error('email') field-error @enderror">
                    <label for="c_email">Tu email (para responderte)</label>
                    <input type="email" id="c_email" name="email" value="{{ old('email', auth()->user()?->email) }}" maxlength="150" required placeholder="tu@email.com">
                    @error('email') <div class="error-text">{{ $message }}</div> @enderror
                </div>
                <div class="form-group @error('message') field-error @enderror">
                    <label for="c_msg">Mensaje</label>
                    <textarea id="c_msg" name="message" rows="4" minlength="10" maxlength="2000" required placeholder="¿En qué podemos ayudarte?">{{ old('message') }}</textarea>
                    @error('message') <div class="error-text">{{ $message }}</div> @enderror
                </div>
                {{-- Trampa para bots: invisible para las personas. --}}
                <div style="position:absolute;left:-9999px" aria-hidden="true">
                    <label for="c_web">No rellenar</label>
                    <input type="text" id="c_web" name="web" tabindex="-1" autocomplete="off">
                </div>
                @error('web') <div class="error-text">{{ $message }}</div> @enderror
                <div class="form-group @error('privacy') field-error @enderror">
                    <label class="consent">
                        <input type="checkbox" name="privacy" value="1" @checked(old('privacy')) required>
                        <span>Acepto que se usen mis datos para responder a mi consulta, según la <a href="{{ route('privacidad') }}" target="_blank">política de privacidad</a>.</span>
                    </label>
                    @error('privacy') <div class="error-text">{{ $message }}</div> @enderror
                </div>
                <button type="submit" class="btn btn-orange">Enviar</button>
            </form>
        </div>
    </div>
@endsection
