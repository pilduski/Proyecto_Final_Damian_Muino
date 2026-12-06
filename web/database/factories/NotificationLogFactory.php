<?php

namespace Database\Factories;

use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\NotificationLog>
 */
class NotificationLogFactory extends Factory
{
    public function definition(): array
    {
        $channel = fake()->randomElement(['email', 'whatsapp']);

        return [
            'reservation_id' => Reservation::factory(),
            'user_id' => User::factory(),
            'channel' => $channel,
            'recipient' => $channel === 'email' ? fake()->safeEmail() : fake()->numerify('6########'),
            'status' => 'mock_sent',
            'message' => 'Confirmación simulada de la reserva.',
        ];
    }
}
