<?php

namespace App\Http\Concerns;

use App\Models\Motorbike;
use Illuminate\Http\Request;

/**
 * Foto de la moto desde el formulario (web y API): archivo subido, URL o la que ya tenía.
 */
trait ResolvesMotorbikePhoto
{
    /**
     * Valor para la columna photo: ruta del archivo subido, la URL indicada o el valor actual.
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
