<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Motorbike extends Model
{
    /** @use HasFactory<\Database\Factories\MotorbikeFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'model',
        'manufactured_at',
        'photo',
        'is_broken',
        'observations',
    ];

    protected function casts(): array
    {
        return [
            'manufactured_at' => 'date',
            'is_broken' => 'boolean',
        ];
    }

    /** Reservas de la moto. */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /** Solo motos operativas (no en reparación, disponibles para reservar). */
    public function scopeOperational($query)
    {
        return $query->where('is_broken', false);
    }

    /**
     * URL utilizable de la foto:
     *  - Si "photo" es una URL completa (http...), se devuelve tal cual.
     *  - Si es una ruta guardada en storage/app/public, se resuelve a /storage/...
     *  - Si no hay foto, se devuelve un placeholder con el nombre de la moto.
     */
    public function getPhotoUrlAttribute(): string
    {
        if (! $this->photo) {
            return 'https://placehold.co/600x400/1A1A1A/FF6F00?text='.urlencode($this->name);
        }

        if (str_starts_with($this->photo, 'http://') || str_starts_with($this->photo, 'https://')) {
            return $this->photo;
        }

        // Rutas que empiezan por "/" son recursos públicos del repo (public/...),
        // p.ej. las fotos de ejemplo en public/images/motorbikes.
        if (str_starts_with($this->photo, '/')) {
            return asset(ltrim($this->photo, '/'));
        }

        // El resto son archivos subidos por el admin al disco "public" de storage.
        return asset('storage/'.ltrim($this->photo, '/'));
    }
}
