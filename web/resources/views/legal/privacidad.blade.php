@extends('layouts.app')

@section('title', 'Política de privacidad · Motos para disfrutar')

@section('content')
    <h1>Política de privacidad</h1>
    <p class="text-muted">Última actualización: {{ $updated }}</p>

    <div class="panel legal">
        <h2>1. Quién trata tus datos</h2>
        <p>
            <strong>Responsable:</strong> {{ $owner }}, autor de Motos para disfrutar, proyecto integrado del ciclo
            de Desarrollo de Aplicaciones Multiplataforma (IES Portada Alta).<br>
            <strong>Contacto:</strong> <a href="mailto:{{ $email }}">{{ $email }}</a>
        </p>
        <p>Es un proyecto académico sin actividad comercial: no se cobra dinero real ni se ceden datos a terceros con fines comerciales.</p>

        <h2>2. Qué datos tratamos, para qué y con qué base legal</h2>
        <table class="legal-table">
            <thead><tr><th>Datos</th><th>Para qué</th><th>Base legal</th><th>Cuánto tiempo</th></tr></thead>
            <tbody>
                <tr><td>Cuenta: nombre, email, teléfono (opcional) y contraseña cifrada</td><td>Darte acceso y gestionar tus reservas</td><td>Ejecución del servicio que pides (art. 6.1.b RGPD)</td><td>Mientras tengas la cuenta</td></tr>
                <tr><td>Reservas: día, turno, moto, forma de pago y comentarios</td><td>Organizar las tandas y enviarte la confirmación por email</td><td>Ejecución del servicio (art. 6.1.b)</td><td>Mientras tengas la cuenta</td></tr>
                <tr><td>Formulario de contacto: nombre, email y mensaje</td><td>Responder a tu consulta</td><td>Tu consentimiento (art. 6.1.a)</td><td>Hasta un año</td></tr>
                <tr><td>Mensajes al asistente virtual</td><td>Responder a tus preguntas</td><td>Tu consentimiento al usarlo (art. 6.1.a)</td><td>Solo durante tu sesión (máx. {{ $sessionMinutes }} minutos); no se guarda el texto</td></tr>
                <tr><td>Registros técnicos: IP, fecha y página visitada</td><td>Seguridad de la web y evitar abusos (límites de uso)</td><td>Interés legítimo (art. 6.1.f)</td><td>Unas dos semanas</td></tr>
            </tbody>
        </table>

        <h2>3. El asistente virtual</h2>
        @if ($chatbotDriver === 'anthropic')
            <p>Tus mensajes se envían a Anthropic (Claude) para generar la respuesta. No escribas datos personales en el chat.</p>
        @else
            <p>El asistente funciona con un <strong>modelo de inteligencia artificial propio</strong>, ejecutado en un equipo del responsable a través de una conexión cifrada. Tus mensajes <strong>no se envían a ninguna empresa de IA</strong>.</p>
        @endif
        <p>Antes de procesar un mensaje, la web elimina emails y teléfonos y rechaza tarjetas, IBAN o DNI: no los escribas en el chat. Del uso del asistente solo se registra si respondió y cuánto ocupó la respuesta, nunca lo que escribiste. Es un sistema automático y puede equivocarse: para reservar, usa siempre la web.</p>

        <h2>4. Pagos</h2>
        @if ($paymentDriver === 'stripe')
            <p>Los pagos se hacen en la página segura de <strong>Stripe</strong> (en modo de pruebas, sin cobros reales). Los datos de la tarjeta los recibe Stripe directamente y nunca pasan por esta web; solo guardamos el importe, el estado y la referencia del pago.</p>
        @else
            <p>Los pagos de esta web son <strong>simulados</strong>: no se piden ni se guardan datos de tarjeta.</p>
        @endif

        <h2>5. A quién se comunican tus datos</h2>
        <p>A nadie con fines comerciales. Los datos se guardan en un servidor de <strong>IONOS</strong> en España (Unión Europea), que actúa como proveedor de alojamiento. El correo sale de nuestro propio servidor de exileware.com.</p>
        <p>La página <em>Ubicación</em> carga el mapa de <strong>OpenStreetMap</strong> y la librería Leaflet desde <strong>cdnjs (Cloudflare)</strong>; al verla, esos servicios reciben tu IP. El botón <em>Cómo llegar</em> abre Google Maps solo si lo pulsas.</p>
        <p>La portada tiene un vídeo de <strong>YouTube</strong> (Google) en modo de privacidad mejorada. Solo se carga si lo aceptas, y entonces YouTube recibe tu IP. Puedes retirar ese consentimiento en la <a href="{{ route('cookies') }}">política de cookies</a>.</p>

        <h2>6. Tus derechos</h2>
        <p>Puedes pedir el acceso, la rectificación o la supresión de tus datos, oponerte a su tratamiento, limitarlo o pedir su portabilidad, y retirar tu consentimiento en cualquier momento, escribiendo a <a href="mailto:{{ $email }}">{{ $email }}</a>. Te responderemos en un plazo máximo de un mes.</p>
        <p>Si crees que no hemos atendido bien tu petición, puedes reclamar ante la <a href="https://www.aepd.es" target="_blank" rel="noopener">Agencia Española de Protección de Datos</a>.</p>

        <h2>7. Seguridad</h2>
        <p>Toda la web funciona con HTTPS, las contraseñas se guardan cifradas, cada piloto solo ve sus propias reservas y la base de datos no es accesible desde internet. Se hacen copias de seguridad diarias.</p>

        <h2>8. Menores</h2>
        <p>No pueden crear una cuenta los menores de 14 años (art. 7 LOPDGDD).</p>
    </div>
@endsection
