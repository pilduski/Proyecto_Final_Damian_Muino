@extends('layouts.app')

@section('title', 'Ubicación · Motos para disfrutar')

@section('content')
    <h1>Cómo llegar</h1>
    <div class="grid grid-2 mt-2">
        <div class="panel">
            <h2>Dirección</h2>
            <p>
                Camino de la Pista, s/n<br>
                28000 — Alrededores de Madrid<br>
                España
            </p>
            <h3>Horario de atención</h3>
            <p>Sábados y domingos de 9:30 a 14:00.</p>
        </div>
        <div class="panel">
            <h2>Mapa</h2>
            <p class="text-muted">
                (En un proyecto real aquí se integraría un mapa de Google Maps / OpenStreetMap.
                Para el ejercicio se muestra una imagen representativa.)
            </p>
            <img src="https://placehold.co/600x300/FF6F00/1A1A1A?text=Mapa+de+la+pista"
                 alt="Mapa de la pista" style="width:100%;border-radius:10px">
        </div>
    </div>
@endsection
