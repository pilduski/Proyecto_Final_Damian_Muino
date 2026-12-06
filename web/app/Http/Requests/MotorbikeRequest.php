<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validación de motos (alta y edición). Solo la usa el administrador, pero
 * la autorización de rol la hace el middleware "admin" de la ruta.
 */
abstract class MotorbikeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'manufactured_at' => ['nullable', 'date', 'before_or_equal:today'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'], // subida opcional
            'photo_url' => ['nullable', 'url', 'max:2048'],                          // alternativa por URL
            'is_broken' => ['sometimes', 'boolean'],
            'observations' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
