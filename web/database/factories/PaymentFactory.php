<?php

namespace Database\Factories;

use App\Models\Reservation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        $amount = fake()->randomElement([10.00, 50.00]);

        return [
            'reservation_id' => Reservation::factory(),
            'provider' => 'mock',
            'payment_type' => $amount >= 50 ? 'full' : 'deposit',
            'amount' => $amount,
            'currency' => 'EUR',
            'status' => 'mock_paid',
            'transaction_reference' => 'MOCK-'.strtoupper(Str::random(8)),
            'raw_response' => ['provider' => 'mock', 'status' => 'succeeded', 'livemode' => false],
        ];
    }
}
