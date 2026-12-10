<?php

namespace App\Http\Requests;

use App\Exceptions\BusinessRuleException;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validación al crear y editar reservas. Formatos en rules(); las reglas de la pista
 * las comprueba ReservationService::assertCanReserve() y salen como error del campo.
 */
abstract class ReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** Reserva que se edita (null al crear). */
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
            // Con errores de formato no se miran las reglas de la pista.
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
