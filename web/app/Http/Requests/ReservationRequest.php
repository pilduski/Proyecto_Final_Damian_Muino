<?php

namespace App\Http\Requests;

use App\Exceptions\BusinessRuleException;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validación compartida para crear y editar reservas.
 *
 * - Las reglas estructurales (campos obligatorios, formatos, enum) van en rules().
 * - Las reglas de NEGOCIO (fin de semana, horario, aforo, moto averiada, etc.)
 *   se delegan en ReservationService::assertCanReserve(), que es la única fuente
 *   de verdad, y se añaden como errores de validación del campo correspondiente.
 */
abstract class ReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** Reserva que se está editando (null al crear). Se excluye de los conteos. */
    abstract protected function ignoredReservation(): ?Reservation;

    public function rules(): array
    {
        return [
            'reservation_date' => ['required', 'date', 'date_format:Y-m-d'],
            'reservation_time' => ['required', Rule::in(config('motocross.slot_times'))],
            'motorbike_id' => ['required', 'integer', 'exists:motorbikes,id'],
            'comments' => ['nullable', 'string', 'max:1000'],
            'payment_type' => ['required', Rule::in(['deposit', 'full'])],
        ];
    }

    public function messages(): array
    {
        return [
            'reservation_time.in' => 'La hora debe ser una de: '.implode(', ', config('motocross.slot_times', [])).'.',
            'motorbike_id.exists' => 'La moto seleccionada no existe.',
            'payment_type.in' => 'El tipo de pago debe ser "deposit" (20%) o "full" (total).',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            // Si ya hay errores estructurales, no comprobamos reglas de negocio
            // (los datos podrían no ser parseables todavía).
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            try {
                app(ReservationService::class)->assertCanReserve(
                    $this->only(['reservation_date', 'reservation_time', 'motorbike_id']),
                    $this->ignoredReservation(),
                );
            } catch (BusinessRuleException $e) {
                $validator->errors()->add($e->field, $e->getMessage());
            }
        });
    }
}
