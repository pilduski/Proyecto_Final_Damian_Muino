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

    /** Motos operativas. */
    public function scopeOperational($query)
    {
        return $query->where('is_broken', false);
    }

    /**
     * URL de la foto: la URL tal cual, la ruta de storage o un placeholder si no hay.
     */
    public function getPhotoUrlAttribute(): string
    {
        if (! $this->photo) {
            return 'https://placehold.co/600x400/1A1A1A/FF6F00?text='.urlencode($this->name);
        }

        if (str_starts_with($this->photo, 'http://') || str_starts_with($this->photo, 'https://')) {
            return $this->photo;
        }

        // Fotos de ejemplo en public/images/motorbikes.
        if (str_starts_with($this->photo, '/')) {
            return asset(ltrim($this->photo, '/'));
        }

        // Fotos subidas por el admin (disco public).
        return asset('storage/'.ltrim($this->photo, '/'));
    }
}
