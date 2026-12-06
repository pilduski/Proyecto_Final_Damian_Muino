@extends('layouts.app')

@section('title', 'Nueva moto · Motos para disfrutar')

@section('content')
    <h1>Nueva moto</h1>
    @include('admin.motorbikes._form', [
        'action' => route('admin.motos.store'),
        'method' => 'POST',
        'motorbike' => null,
    ])
@endsection
