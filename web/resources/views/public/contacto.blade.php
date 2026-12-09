@extends('layouts.app')

@section('title', 'Contacto · Motos para disfrutar')

@section('content')
    <h1>Contacto</h1>
    <div class="grid grid-2 mt-2">
        <div class="panel">
            <h2>Datos de contacto</h2>
            <p>
                📞 Teléfono: 600 000 000<br>
                ✉️ Email: <a href="mailto:info@motos.exileware.com">info@motos.exileware.com</a>
            </p>
            <p class="text-muted">
                Las confirmaciones de reserva se envían por email de forma
                <strong>simulada</strong> en este proyecto académico. Para dudas rápidas tienes
                el asistente virtual (botón 💬 abajo a la derecha).
            </p>
        </div>
        <div class="panel">
            <h2>Escríbenos</h2>
            {{-- Formulario de demostración (no envía nada real). --}}
            <form onsubmit="event.preventDefault(); alert('Mensaje de ejemplo: en este ejercicio el formulario de contacto no envía datos reales.');">
                <div class="form-group">
                    <label for="c_name">Nombre</label>
                    <input type="text" id="c_name" placeholder="Tu nombre">
                </div>
                <div class="form-group">
                    <label for="c_msg">Mensaje</label>
                    <textarea id="c_msg" rows="4" placeholder="¿En qué podemos ayudarte?"></textarea>
                </div>
                <button type="submit" class="btn">Enviar</button>
            </form>
        </div>
    </div>
@endsection
