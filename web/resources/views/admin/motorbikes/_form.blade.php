{{--
    Formulario compartido de moto (crear / editar).
    Variables: $action, $method ('POST'|'PUT'), $motorbike (Motorbike|null)
--}}
@php $m = $motorbike ?? null; @endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data">
    @csrf
    @if (($method ?? 'POST') === 'PUT') @method('PUT') @endif

    <div class="grid grid-2">
        <div class="form-group @error('name') field-error @enderror">
            <label for="name">Nombre</label>
            <input type="text" id="name" name="name" value="{{ old('name', $m?->name) }}" required>
            @error('name') <div class="error-text">{{ $message }}</div> @enderror
        </div>

        <div class="form-group @error('model') field-error @enderror">
            <label for="model">Modelo</label>
            <input type="text" id="model" name="model" value="{{ old('model', $m?->model) }}" placeholder="ej. Honda CRF250R">
            @error('model') <div class="error-text">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="form-group @error('manufactured_at') field-error @enderror">
        <label for="manufactured_at">Fecha de fabricación</label>
        <input type="date" id="manufactured_at" name="manufactured_at"
               value="{{ old('manufactured_at', optional($m?->manufactured_at)->format('Y-m-d')) }}">
        @error('manufactured_at') <div class="error-text">{{ $message }}</div> @enderror
    </div>

    <div class="grid grid-2">
        <div class="form-group @error('photo') field-error @enderror">
            <label for="photo">Foto (subir archivo)</label>
            <input type="file" id="photo" name="photo" accept="image/*">
            <div class="help">JPG/PNG/WEBP, máx. 2 MB. Opcional.</div>
            @error('photo') <div class="error-text">{{ $message }}</div> @enderror
        </div>
        <div class="form-group @error('photo_url') field-error @enderror">
            <label for="photo_url">…o URL de la foto</label>
            <input type="url" id="photo_url" name="photo_url"
                   value="{{ old('photo_url', (str_starts_with((string) $m?->photo, 'http')) ? $m?->photo : '') }}"
                   placeholder="https://...">
            @error('photo_url') <div class="error-text">{{ $message }}</div> @enderror
        </div>
    </div>

    @if ($m && $m->photo)
        <p class="help">Foto actual:</p>
        <img src="{{ $m->photo_url }}" alt="" style="width:160px;border-radius:8px;margin-bottom:1rem">
    @endif

    <div class="form-group">
        <label style="font-weight:400">
            <input type="checkbox" name="is_broken" value="1" style="width:auto"
                   @checked(old('is_broken', $m?->is_broken)) >
            Marcar como <strong>averiada</strong> (no podrá reservarse)
        </label>
    </div>

    <div class="form-group @error('observations') field-error @enderror">
        <label for="observations">Observaciones</label>
        <textarea id="observations" name="observations" rows="3">{{ old('observations', $m?->observations) }}</textarea>
        @error('observations') <div class="error-text">{{ $message }}</div> @enderror
    </div>

    <button type="submit" class="btn btn-orange">Guardar</button>
    <a href="{{ route('admin.motos.index') }}" class="btn btn-ghost">Volver</a>
</form>
