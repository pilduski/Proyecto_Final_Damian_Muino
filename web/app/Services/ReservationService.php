<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Motorbike;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Notifications\MockEmailService;
use App\Services\Notifications\MockWhatsAppService;
use App\Models\Payment;
use App\Services\Payment\MockPaymentService;
use App\Services\Payment\StripePaymentService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Servicio central de reservas.
 *
 * Concentra TODA la lógica de negocio para no ensuciar los controladores:
 *  - Validación de las reglas de la pista (fin de semana, horario, aforo, etc.).
 *  - Cálculo del precio y del importe a pagar.
 *  - Creación / actualización / cancelación de reservas (en transacción).
 *  - Orquestación del pago (simulado o Stripe) y de los avisos de email y WhatsApp.
 *
 * Tanto los controladores web como los de la API (y los tests) usan este
 * servicio, de modo que las reglas viven en un único sitio.
 */
class ReservationService
{
    public function __construct(
        private readonly MockPaymentService $paymentService,
        private readonly MockEmailService $emailService,
        private readonly MockWhatsAppService $whatsAppService,
        private readonly StripePaymentService $stripe,
    ) {}

    /** ¿Se cobra con Stripe (true) o con la pasarela simulada (false)? */
    public function usesStripe(): bool
    {
        return config('motocross.payment_driver') === 'stripe';
    }

    /* ================================================================== */
    /* Precio                                                             */
    /* ================================================================== */

    /**
     * Devuelve ['total_price' => x, 'payment_amount' => y] según el tipo de pago.
     *
     * @param  'deposit'|'full'  $paymentType
     * @return array{total_price: float, payment_amount: float}
     */
    public function pricing(string $paymentType): array
    {
        $total = round((float) config('motocross.price', 50.00), 2);
        $depositPercent = (int) config('motocross.deposit_percent', 20);

        $amount = $paymentType === 'full'
            ? $total
            : round($total * $depositPercent / 100, 2);

        return ['total_price' => $total, 'payment_amount' => $amount];
    }

    /* ================================================================== */
    /* Validación de reglas de negocio                                    */
    /* ================================================================== */

    /**
     * Comprueba TODAS las reglas de negocio para crear/editar una reserva.
     * Lanza BusinessRuleException (con el campo asociado) en el primer fallo.
     *
     * @param  array{reservation_date:string, reservation_time:string, motorbike_id:int|string}  $data
     * @param  Reservation|null  $ignore  Reserva que se está editando (se excluye de los conteos).
     * @param  bool  $lock  Si true, bloquea las filas del turno (uso dentro de transacción).
     */
    public function assertCanReserve(array $data, ?Reservation $ignore = null, bool $lock = false): void
    {
        $date = $data['reservation_date'];
        $time = $data['reservation_time'];
        $motorbikeId = (int) $data['motorbike_id'];

        // Las reservas que no se pagaron a tiempo dejan de ocupar plaza.
        Reservation::releaseExpiredHolds();

        $carbon = Carbon::parse($date);

        // 1) Solo sábado o domingo.
        if (! in_array($carbon->dayOfWeekIso, config('motocross.allowed_weekdays', [6, 7]), true)) {
            throw new BusinessRuleException('reservation_date', 'Solo se puede reservar en sábado o domingo.');
        }

        // 2) Hora válida (10:00, 11:00, 12:00 o 13:00).
        if (! in_array($time, config('motocross.slot_times', []), true)) {
            throw new BusinessRuleException('reservation_time', 'La hora debe ser una de: '.implode(', ', config('motocross.slot_times', [])).'.');
        }

        // 3) El turno no puede estar en el pasado.
        $slotStart = Carbon::parse($date.' '.$time);
        if ($slotStart->isPast()) {
            throw new BusinessRuleException('reservation_date', 'No se puede reservar en una fecha/hora pasada.');
        }

        // 4) Máximo 30 días de antelación.
        $maxDays = (int) config('motocross.max_advance_days', 30);
        if ($carbon->startOfDay()->gt(Carbon::today()->addDays($maxDays))) {
            throw new BusinessRuleException('reservation_date', "Solo se puede reservar con un máximo de {$maxDays} días de antelación.");
        }

        // 5) La moto debe existir y no estar averiada.
        $motorbike = Motorbike::find($motorbikeId);
        if (! $motorbike) {
            throw new BusinessRuleException('motorbike_id', 'La moto seleccionada no existe.');
        }
        if ($motorbike->is_broken) {
            throw new BusinessRuleException('motorbike_id', 'No se puede reservar una moto marcada como averiada.');
        }

        // 6) La moto no puede estar ya reservada en ese turno.
        $motorbikeTakenQuery = Reservation::query()
            ->whereDate('reservation_date', $date)
            ->where('reservation_time', $time)
            ->where('motorbike_id', $motorbikeId)
            ->when($ignore, fn ($q) => $q->where('id', '!=', $ignore->id));

        if ($lock) {
            $motorbikeTakenQuery->lockForUpdate();
        }
        if ($motorbikeTakenQuery->exists()) {
            throw new BusinessRuleException('motorbike_id', 'Esa moto ya está reservada en ese turno.');
        }

        // 7) El turno no puede superar el aforo máximo.
        $maxPerSlot = (int) config('motocross.max_per_slot', 5);
        $slotCountQuery = Reservation::query()
            ->whereDate('reservation_date', $date)
            ->where('reservation_time', $time)
            ->when($ignore, fn ($q) => $q->where('id', '!=', $ignore->id));

        if ($lock) {
            $slotCountQuery->lockForUpdate();
        }
        if ($slotCountQuery->count() >= $maxPerSlot) {
            throw new BusinessRuleException('reservation_time', "Este turno está completo (máximo {$maxPerSlot} pilotos).");
        }
    }

    /* ================================================================== */
    /* Crear / Actualizar / Cancelar                                      */
    /* ================================================================== */

    /**
     * Crea una reserva para $user, simula el pago y envía las confirmaciones.
     *
     * @param  array{reservation_date:string, reservation_time:string, motorbike_id:int|string, payment_type:string, comments?:string|null}  $data
     */
    public function create(User $user, array $data): Reservation
    {
        return DB::transaction(function () use ($user, $data) {
            // Revalidamos con bloqueo de filas para evitar carreras (dos reservas
            // simultáneas que llenen el último hueco del turno).
            $this->assertCanReserve($data, null, lock: true);

            $pricing = $this->pricing($data['payment_type']);

            $reservation = $user->reservations()->create([
                'motorbike_id' => $data['motorbike_id'],
                'reservation_date' => $data['reservation_date'],
                'reservation_time' => $data['reservation_time'],
                'comments' => $data['comments'] ?? null,
                'payment_type' => $data['payment_type'],
                'payment_status' => 'pending',
                'payment_amount' => $pricing['payment_amount'],
                'total_price' => $pricing['total_price'],
                // Con Stripe la plaza queda bloqueada mientras el piloto paga.
                'payment_expires_at' => $this->usesStripe()
                    ? now()->addMinutes((int) config('motocross.payment_hold_minutes', 30))
                    : null,
            ]);

            // Con Stripe el pago y los avisos llegan después, por el webhook.
            if (! $this->usesStripe()) {
                $this->processPaymentAndNotifications($reservation);
            }

            return $reservation->fresh(['motorbike', 'payment', 'user']);
        });
    }

    /**
     * URL de la página de pago de Stripe para una reserva pendiente.
     * Se llama fuera de la transacción porque habla con Stripe por red.
     */
    public function checkoutUrl(Reservation $reservation): string
    {
        if (! $reservation->isAwaitingPayment()) {
            throw new BusinessRuleException('payment_type', 'Esta reserva no está pendiente de pago.');
        }

        return $this->stripe->createCheckout($reservation);
    }

    /**
     * Stripe confirma el pago (webhook o vuelta del piloto a la web).
     * Es idempotente: si llega dos veces, la segunda no hace nada.
     */
    public function confirmStripePayment(Payment $payment, \Stripe\Checkout\Session $session): void
    {
        if ($session->payment_status !== 'paid' || $payment->status === 'paid' || $payment->status === 'refunded') {
            return;
        }

        DB::transaction(function () use ($payment, $session) {
            $this->stripe->markPayment($payment, $session, 'paid');
            $reservation = Reservation::withTrashed()->lockForUpdate()->find($payment->reservation_id);

            // Pagó tarde: la reserva ya se había liberado. Le devolvemos el dinero.
            if (! $reservation || $reservation->trashed()) {
                $this->stripe->refund($reservation ?? $payment->reservation()->withTrashed()->first());

                return;
            }

            $reservation->update(['payment_status' => 'paid', 'payment_expires_at' => null]);
            $this->sendConfirmations($reservation);
        });
    }

    /** La sesión de Stripe caducó sin pagar: si la reserva seguía pendiente, se libera. */
    public function expireStripePayment(Payment $payment, \Stripe\Checkout\Session $session): void
    {
        if ($payment->status !== 'pending') {
            return;
        }

        $this->stripe->markPayment($payment, $session, 'expired');
        $reservation = $payment->reservation;

        $otherOpen = $reservation?->payments()->where('status', 'pending')->exists();
        if ($reservation && $reservation->payment_status === 'pending' && ! $otherOpen) {
            $reservation->update(['payment_status' => 'failed']);
            $reservation->delete();
        }
    }

    /**
     * Actualiza una reserva existente. Si cambia el tipo de pago, recalcula el
     * importe y vuelve a simular el pago.
     */
    public function update(Reservation $reservation, array $data): Reservation
    {
        return DB::transaction(function () use ($reservation, $data) {
            $this->assertCanReserve($data, $reservation, lock: true);

            $pricing = $this->pricing($data['payment_type']);
            $paymentTypeChanged = $reservation->payment_type !== $data['payment_type'];

            // Con Stripe, una reserva ya cobrada no puede cambiar de importe.
            if ($paymentTypeChanged && $this->usesStripe() && $reservation->payment_status === 'paid') {
                throw new BusinessRuleException('payment_type',
                    'Esta reserva ya está pagada. Para cambiar la forma de pago, cancélala (se te devuelve el dinero) y vuelve a reservar.');
            }

            $reservation->update([
                'motorbike_id' => $data['motorbike_id'],
                'reservation_date' => $data['reservation_date'],
                'reservation_time' => $data['reservation_time'],
                'comments' => $data['comments'] ?? null,
                'payment_type' => $data['payment_type'],
                'payment_amount' => $pricing['payment_amount'],
                'total_price' => $pricing['total_price'],
            ]);

            // Si cambió el importe, registramos un nuevo pago simulado.
            // (Con Stripe, el nuevo importe se cobra al pulsar "Pagar".)
            if ($paymentTypeChanged && ! $this->usesStripe()) {
                $this->paymentService->charge($reservation, $pricing['payment_amount'], $data['payment_type']);
                $reservation->update(['payment_status' => 'mock_paid']);
            }

            return $reservation->fresh(['motorbike', 'payment', 'user']);
        });
    }

    /**
     * Cancela (soft delete) una reserva. Mantenemos el histórico de pagos y
     * avisos asociados para poder explicarlo/auditarlo.
     */
    public function cancel(Reservation $reservation): bool
    {
        $refunded = false;

        if ($this->usesStripe()) {
            if ($reservation->payment_status === 'paid') {
                // Reembolso automático de lo pagado (señal o total).
                $refunded = $this->stripe->refund($reservation);
            } else {
                // Que no se pueda pagar una reserva ya cancelada.
                $this->stripe->expireOpenSessions($reservation);
            }
        }

        $reservation->delete();

        return $refunded;
    }

    /* ================================================================== */
    /* Pago + notificaciones simuladas                                    */
    /* ================================================================== */

    /**
     * Simula el cobro y envía email + WhatsApp de confirmación, dejando
     * registro en BD (payments y notification_logs).
     */
    private function processPaymentAndNotifications(Reservation $reservation): void
    {
        // 1) Pago simulado.
        $payment = $this->paymentService->charge(
            $reservation,
            (float) $reservation->payment_amount,
            $reservation->payment_type,
        );

        $reservation->update([
            'payment_status' => $payment->status, // mock_paid
        ]);

        $this->sendConfirmations($reservation);
    }

    /** Email + WhatsApp de confirmación (simulados), con su marca en la reserva. */
    private function sendConfirmations(Reservation $reservation): void
    {
        // 2) Email simulado.
        $emailLog = $this->emailService->sendReservationConfirmation($reservation);

        // 3) WhatsApp simulado.
        $whatsAppLog = $this->whatsAppService->sendReservationConfirmation($reservation);

        // 4) Marcamos las confirmaciones en la reserva.
        $reservation->update([
            'confirmation_email_sent' => $emailLog->status === 'mock_sent',
            'confirmation_whatsapp_sent' => $whatsAppLog->status === 'mock_sent',
        ]);
    }
}
