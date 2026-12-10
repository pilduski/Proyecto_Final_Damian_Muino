@extends('layouts.app')

@section('title', ($completado ? 'Pago recibido' : 'Pago no completado').' · Motos para disfrutar')

@section('content')
    <div class="panel" style="max-width: 560px; margin: 2rem auto; text-align: center;">
        @if ($completado)
            <h1>Pago recibido</h1>
            <p>Gracias. En unos segundos verás la reserva como <strong>pagada</strong> en la app y te llegará el email de confirmación.</p>
        @else
            <h1>Pago no completado</h1>
            <p>No se ha cobrado nada. Tu moto sigue guardada un rato: vuelve a la app y pulsa <strong>Pagar</strong> para terminar.</p>
        @endif

        {{-- Esquema registrado en el AndroidManifest de la app. --}}
        <p><a href="motosparadisfrutar://reservas" class="btn btn-orange">Volver a la app</a></p>
        <p class="text-muted">Si el botón no funciona, cierra esta pestaña y abre la app.</p>
    </div>
@endsection
