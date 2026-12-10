@extends('layouts.app')

@section('title', 'Aviso legal · Motos para disfrutar')

@section('content')
    <h1>Aviso legal</h1>
    <p class="text-muted">Última actualización: {{ $updated }}</p>

    <div class="panel legal">
        <h2>Titular</h2>
        <p>
            Este sitio web, <strong>{{ config('app.url') }}</strong>, es un proyecto integrado del ciclo de Desarrollo de
            Aplicaciones Multiplataforma (IES Portada Alta) realizado por <strong>{{ $owner }}</strong>.<br>
            Contacto: <a href="mailto:{{ $email }}">{{ $email }}</a>
        </p>

        <h2>Finalidad</h2>
        <p>
            "Motos para disfrutar" es una <strong>demostración académica</strong> de un sistema de reservas de tandas de motocross.
            No es un negocio real en funcionamiento: no hay actividad comercial, los pagos son de prueba y no se cobra dinero.
            Las tandas, precios y motos que aparecen son ficticios.
        </p>

        <h2>Uso del sitio</h2>
        <p>Quien use la web se compromete a hacerlo de buena fe y a no intentar acceder a datos de otras personas, saturar el servicio ni usar el formulario o el asistente para enviar contenido ilícito o publicidad.</p>

        <h2>Contenidos y propiedad intelectual</h2>
        <p>El código y los textos son obra del autor del proyecto. Las fotografías de las motos son imágenes de ejemplo con fines educativos. Si eres titular de algún contenido y quieres que se retire, escríbenos y lo quitaremos.</p>

        <h2>Enlaces externos</h2>
        <p>La web enlaza a servicios de terceros (OpenStreetMap, Google Maps y fichas de pistas de motocross). La página <em>Ubicación</em> muestra pistas públicas de otros negocios solo como información: no tenemos relación con ellas ni respondemos de su contenido.</p>
        <p>El vídeo de la portada es de su autor y se muestra con el reproductor de YouTube, con su nombre y un enlace al original.</p>

        <h2>Responsabilidad</h2>
        <p>Al ser un proyecto académico, la información se ofrece tal cual y puede contener errores. El asistente virtual es automático y sus respuestas son orientativas.</p>

        <h2>Protección de datos y cookies</h2>
        <p>Consulta la <a href="{{ route('privacidad') }}">política de privacidad</a> y la <a href="{{ route('cookies') }}">política de cookies</a>.</p>

        <h2>Legislación</h2>
        <p>Se aplica la legislación española: Ley 34/2002 de servicios de la sociedad de la información (LSSI), Reglamento (UE) 2016/679 (RGPD) y Ley Orgánica 3/2018 (LOPDGDD).</p>
    </div>
@endsection
