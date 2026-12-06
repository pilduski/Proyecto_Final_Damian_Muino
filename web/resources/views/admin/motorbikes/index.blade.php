@extends('layouts.app')

@section('title', 'Motos (admin) · Motos para disfrutar')

@section('content')
    <div class="page-head">
        <h1>Motos</h1>
        <a href="{{ route('admin.motos.create') }}" class="btn btn-orange">+ Nueva moto</a>
    </div>

    <div class="panel table-wrap">
        <table>
            <thead>
                <tr><th></th><th>Nombre</th><th>Modelo</th><th>Fabricación</th><th>Estado</th><th>Acciones</th></tr>
            </thead>
            <tbody>
                @forelse ($motorbikes as $motorbike)
                    <tr>
                        <td><img src="{{ $motorbike->photo_url }}" alt="" style="width:60px;height:45px;object-fit:cover;border-radius:6px"></td>
                        <td><strong>{{ $motorbike->name }}</strong></td>
                        <td>{{ $motorbike->model ?? '—' }}</td>
                        <td>{{ optional($motorbike->manufactured_at)->format('d/m/Y') ?? '—' }}</td>
                        <td>
                            @if ($motorbike->is_broken)
                                <span class="badge badge-broken">Averiada</span>
                            @else
                                <span class="badge badge-ok">Operativa</span>
                            @endif
                        </td>
                        <td>
                            <div class="row-actions">
                                <a href="{{ route('admin.motos.edit', $motorbike) }}" class="btn btn-ghost btn-sm">Editar</a>
                                <form method="POST" action="{{ route('admin.motos.destroy', $motorbike) }}"
                                      onsubmit="return confirm('¿Eliminar esta moto?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-danger btn-sm">Eliminar</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">No hay motos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $motorbikes->links('pagination.simple') }}
@endsection
