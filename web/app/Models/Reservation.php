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
        'payment_expires_at',
        'payment_amount',
        'total_price',
        'confirmation_email_sent',
    ];

    protected function casts(): array
    {
        return [
            'reservation_date' => 'date:Y-m-d',
            // reservation_time es TIME en la BD; el accessor lo deja en H:i.
            'payment_expires_at' => 'datetime',
            'payment_amount' => 'decimal:2',
            'total_price' => 'decimal:2',
            'confirmation_email_sent' => 'boolean',
        ];
    }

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

    /** Último pago registrado. */
    public function payment()
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function notificationLogs(): HasMany
    {
        return $this->hasMany(NotificationLog::class);
    }

    /** Hora en formato H:i, sin segundos. */
    public function getReservationTimeAttribute($value): string
    {
        return Carbon::parse($value)->format('H:i');
    }

    /** Fecha y hora juntas en un Carbon. */
    public function getStartsAtAttribute(): Carbon
    {
        return Carbon::parse(
            $this->reservation_date->format('Y-m-d').' '.$this->reservation_time
        );
    }

    /** Texto del estado del pago para las vistas. */
    public function getPaymentStatusLabelAttribute(): string
    {
        return match ($this->payment_status) {
            'pending' => 'Pendiente de pago',
            'paid' => 'Pagado',
            'mock_paid' => 'Pagado (simulado)',
            'failed' => 'Pago no completado',
            default => (string) $this->payment_status,
        };
    }

    /** Clase CSS de la etiqueta del estado del pago. */
    public function getPaymentStatusBadgeAttribute(): string
    {
        return match ($this->payment_status) {
            'paid', 'mock_paid' => 'badge-ok',
            'pending' => 'badge-info',
            default => 'badge-broken',
        };
    }

    public function isAwaitingPayment(): bool
    {
        return $this->payment_status === 'pending' && $this->payment_expires_at !== null;
    }

    /**
     * Libera las reservas pendientes de pago que han caducado. Se llama antes de
     * mirar la disponibilidad, así no hace falta una tarea programada.
     */
    public static function releaseExpiredHolds(): int
    {
        $expired = static::query()
            ->where('payment_status', 'pending')
            ->whereNotNull('payment_expires_at')
            ->where('payment_expires_at', '<', now())
            ->get();

        foreach ($expired as $reservation) {
            $reservation->payments()->where('status', 'pending')->update(['status' => 'expired']);
            $reservation->update(['payment_status' => 'failed']);
            $reservation->delete();
        }

        return $expired->count();
    }

    /**
     * Reservas futuras, de la más próxima a la más lejana.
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
