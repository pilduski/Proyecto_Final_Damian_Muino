<?php

namespace App\Http\Concerns;

use App\Models\Motorbike;
use Illuminate\Http\Request;

/**
 * Lógica compartida (web y API) para resolver la foto de una moto a partir
 * del formulario: archivo subido, URL externa, o nada (se mantiene la actual).
 */
trait ResolvesMotorbikePhoto
{
    /**
     * Devuelve el valor a guardar en la columna "photo":
     *  - ruta 'motorbikes/xxxx.jpg' si se sube un archivo,
     *  - la URL tal cual si se indica photo_url,
     *  - o el valor actual de la moto (sin cambios).
     */
    protected function resolvePhotoValue(Request $request, ?Motorbike $motorbike = null): ?string
    {
        if ($request->hasFile('photo')) {
            return $request->file('photo')->store('motorbikes', 'public');
        }

        if ($request->filled('photo_url')) {
            return $request->input('photo_url');
        }

        return $motorbike?->photo;
    }
}
