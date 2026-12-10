@extends('layouts.app')

@section('title', 'Política de cookies · Motos para disfrutar')

@section('content')
    <h1>Política de cookies</h1>
    <p class="text-muted">Última actualización: {{ $updated }}</p>

    <div class="panel legal">
        <p>Esta web <strong>solo usa cookies técnicas</strong>, necesarias para que funcione. No usamos cookies de análisis, de publicidad ni de redes sociales, así que no hace falta pedirte permiso para ellas (art. 22.2 LSSI y guía de cookies de la AEPD).</p>

        <table class="legal-table">
            <thead><tr><th>Cookie</th><th>Para qué sirve</th><th>Duración</th></tr></thead>
            <tbody>
                <tr><td><code>{{ $sessionCookie }}</code></td><td>Mantener tu sesión iniciada y la conversación con el asistente</td><td>{{ $sessionMinutes }} minutos sin actividad</td></tr>
                <tr><td><code>XSRF-TOKEN</code></td><td>Proteger los formularios frente a envíos falsificados</td><td>{{ $sessionMinutes }} minutos</td></tr>
            </tbody>
        </table>

        <p>El aviso de cookies que ves al entrar se recuerda en tu propio navegador (almacenamiento local) para no volver a mostrarlo. No se envía a ningún servidor.</p>

        <h2>Servicios de terceros</h2>
        <p>La página <em>Ubicación</em> carga el mapa desde OpenStreetMap y cdnjs (Cloudflare). Estos servicios no instalan cookies en esta web, pero reciben tu IP al descargar el mapa. Más información en la <a href="{{ route('privacidad') }}">política de privacidad</a>.</p>
        <p>La portada incluye un vídeo de YouTube en su modo de privacidad mejorada (youtube-nocookie.com). Al reproducirse, YouTube (Google) recibe tu IP y puede guardar datos en tu navegador según su propia política. Puedes evitarlo bloqueando ese dominio en tu navegador.</p>

        <h2>Cómo borrarlas</h2>
        <p>Puedes borrar o bloquear las cookies desde la configuración de tu navegador. Si bloqueas las cookies técnicas, no podrás iniciar sesión ni enviar formularios.</p>
    </div>
@endsection
