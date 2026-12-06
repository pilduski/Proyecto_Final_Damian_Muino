<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class Reservation extends Model
{
    /** @use HasFactory<\Database\Factories\ReservationFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'motorbike_id',
        'reservation_date',
        'reservation_time',
        'comments',
        'payment_type',
        'payment_status',
        'payment_amount',
        'total_price',
        'confirmation_email_sent',
        'confirmation_whatsapp_sent',
    ];

    protected function casts(): array
    {
        return [
            'reservation_date' => 'date:Y-m-d',
            // reservation_time se guarda como TIME; lo normalizamos a H:i con accessor.
            'payment_amount' => 'decimal:2',
            'total_price' => 'decimal:2',
            'confirmation_email_sent' => 'boolean',
            'confirmation_whatsapp_sent' => 'boolean',
        ];
    }

    /* ------------------------------------------------------------------ */
    /* Relaciones                                                          */
    /* ------------------------------------------------------------------ */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function motorbike(): BelongsTo
    {
        return $this->belongsTo(Motorbike::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** Último pago registrado (el que se muestra como estado actual). */
    public function payment()
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function notificationLogs(): HasMany
    {
        return $this->hasMany(NotificationLog::class);
    }

    /* ------------------------------------------------------------------ */
    /* Accessors                                                           */
    /* ------------------------------------------------------------------ */

    /** Devuelve la hora siempre como H:i (ej. "10:00"), sin segundos. */
    public function getReservationTimeAttribute($value): string
    {
        return Carbon::parse($value)->format('H:i');
    }

    /** Fecha + hora combinadas en un Carbon, útil para comparar con "ahora". */
    public function getStartsAtAttribute(): Carbon
    {
        return Carbon::parse(
            $this->reservation_date->format('Y-m-d').' '.$this->reservation_time
        );
    }

    /* ------------------------------------------------------------------ */
    /* Scopes                                                              */
    /* ------------------------------------------------------------------ */

    /**
     * Solo reservas futuras (incluye el día de hoy a partir de la hora actual).
     * Se ordenan de más próximas a más lejanas.
     */
    public function scopeUpcoming(Builder $query): Builder
    {
        $today = Carbon::today()->toDateString();
        $now = Carbon::now()->format('H:i:s');

        return $query
            ->where(function (Builder $q) use ($today, $now) {
                $q->whereDate('reservation_date', '>', $today)
                  ->orWhere(function (Builder $q2) use ($today, $now) {
                      $q2->whereDate('reservation_date', $today)
                         ->whereTime('reservation_time', '>=', $now);
                  });
            })
            ->orderBy('reservation_date')
            ->orderBy('reservation_time');
    }
}
