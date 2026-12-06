@extends('layouts.app')

@section('title', 'Editar moto · Motos para disfrutar')

@section('content')
    <h1>Editar moto: {{ $motorbike->name }}</h1>
    @include('admin.motorbikes._form', [
        'action' => route('admin.motos.update', $motorbike),
        'method' => 'PUT',
        'motorbike' => $motorbike,
    ])
@endsection
