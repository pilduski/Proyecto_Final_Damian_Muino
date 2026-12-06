<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Reservation */
class ReservationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reservation_date' => $this->reservation_date->toDateString(),
            'reservation_time' => $this->reservation_time, // accessor -> "H:i"
            'comments' => $this->comments,
            'payment_type' => $this->payment_type,
            'payment_status' => $this->payment_status,
            'payment_amount' => number_format((float) $this->payment_amount, 2, '.', ''),
            'total_price' => number_format((float) $this->total_price, 2, '.', ''),
            'confirmation_email_sent' => (bool) $this->confirmation_email_sent,
            'confirmation_whatsapp_sent' => (bool) $this->confirmation_whatsapp_sent,
            'motorbike' => new MotorbikeResource($this->whenLoaded('motorbike')),
            'payment' => new PaymentResource($this->whenLoaded('payment')),
            'user' => new UserResource($this->whenLoaded('user')),
            'created_at' => optional($this->created_at)->toIso8601String(),
        ];
    }
}
