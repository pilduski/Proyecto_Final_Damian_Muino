<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'privacy_accepted_at',
        'role',
        'is_blocked',
        'blocked_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_blocked' => 'boolean',
            'blocked_at' => 'datetime',
        ];
    }

    /** ¿Es administrador? Usado por el middleware y las vistas. */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** ¿Tiene el acceso bloqueado por el administrador? */
    public function isBlocked(): bool
    {
        return (bool) $this->is_blocked;
    }

    /** Reservas que pertenecen al usuario. */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }
}
