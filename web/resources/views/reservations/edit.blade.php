@extends('layouts.app')

@section('title', 'Editar reserva · Motos para disfrutar')

@section('content')
    <h1>Editar reserva</h1>
    <div class="panel">
        @include('reservations._form', [
            'action' => route('reservas.update', $reservation),
            'method' => 'PUT',
            'reservation' => $reservation,
        ])
    </div>
@endsection
