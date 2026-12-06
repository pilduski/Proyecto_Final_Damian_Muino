@extends('layouts.app')

@section('title', 'Nueva reserva · Motos para disfrutar')

@section('content')
    <h1>Nueva reserva</h1>
    <div class="panel">
        @include('reservations._form', [
            'action' => route('reservas.store'),
            'method' => 'POST',
            'reservation' => null,
        ])
    </div>
@endsection
