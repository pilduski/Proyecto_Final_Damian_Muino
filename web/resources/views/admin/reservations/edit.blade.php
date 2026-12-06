@extends('layouts.app')

@section('title', 'Editar reserva #'.$reservation->id.' · Admin')

@section('content')
    <h1>Editar reserva #{{ $reservation->id }}</h1>
    <p class="text-muted">Piloto: {{ $reservation->user?->name }}</p>

    <div class="panel">
        <form method="POST" action="{{ route('admin.reservas.update', $reservation) }}">
            @csrf @method('PUT')

            <div class="grid grid-2">
                <div class="form-group @error('reservation_date') field-error @enderror">
                    <label for="reservation_date">Fecha (sábado o domingo)</label>
                    <input type="date" id="reservation_date" name="reservation_date"
                           value="{{ old('reservation_date', $reservation->reservation_date->format('Y-m-d')) }}" required>
                    @error('reservation_date') <div class="error-text">{{ $message }}</div> @enderror
                </div>

                <div class="form-group @error('reservation_time') field-error @enderror">
                    <label for="reservation_time">Hora</label>
                    <select id="reservation_time" name="reservation_time" required>
                        @foreach ($slotTimes as $time)
                            <option value="{{ $time }}" @selected(old('reservation_time', $reservation->reservation_time) === $time)>{{ $time }}</option>
                        @endforeach
                    </select>
                    @error('reservation_time') <div class="error-text">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="form-group @error('motorbike_id') field-error @enderror">
                <label for="motorbike_id">Moto</label>
                <select id="motorbike_id" name="motorbike_id" required>
                    @foreach ($motorbikes as $motorbike)
                        <option value="{{ $motorbike->id }}" @selected((int) old('motorbike_id', $reservation->motorbike_id) === $motorbike->id)>
                            {{ $motorbike->name }}
                        </option>
                    @endforeach
                </select>
                @error('motorbike_id') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            <div class="form-group @error('comments') field-error @enderror">
                <label for="comments">Comentarios</label>
                <textarea id="comments" name="comments" rows="3">{{ old('comments', $reservation->comments) }}</textarea>
                @error('comments') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            <div class="form-group @error('payment_type') field-error @enderror">
                <label for="payment_type">Tipo de pago</label>
                <select id="payment_type" name="payment_type" required>
                    <option value="deposit" @selected(old('payment_type', $reservation->payment_type) === 'deposit')>Señal del 20%</option>
                    <option value="full" @selected(old('payment_type', $reservation->payment_type) === 'full')>Pago total</option>
                </select>
                @error('payment_type') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            <button type="submit" class="btn btn-orange">Guardar</button>
            <a href="{{ route('admin.reservas.index') }}" class="btn btn-ghost">Volver</a>
        </form>
    </div>
@endsection
