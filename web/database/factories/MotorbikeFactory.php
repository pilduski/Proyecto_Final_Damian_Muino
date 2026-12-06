<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Motorbike>
 */
class MotorbikeFactory extends Factory
{
    public function definition(): array
    {
        $models = ['Honda CRF250R', 'KTM 250 SX-F', 'Yamaha YZ250F', 'Kawasaki KX250', 'Suzuki RM-Z250', 'Honda CRF450R', 'KTM 350 SX-F', 'Yamaha YZ450F'];

        return [
            'name' => fake()->randomElement(['Rayo', 'Tronante', 'Centella', 'Avispa', 'Demonio', 'Brisa', 'Tornado', 'Azabache', 'Furia', 'Bestia']).' #'.fake()->numberBetween(1, 99),
            'model' => fake()->randomElement($models),
            'manufactured_at' => fake()->dateTimeBetween('-10 years', '-1 years')->format('Y-m-d'),
            'photo' => null,
            'is_broken' => false,
            'observations' => fake()->boolean(30) ? fake()->sentence() : null,
        ];
    }

    /** Moto averiada / en reparación (no reservable). */
    public function broken(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_broken' => true,
            'observations' => 'En el taller por avería mecánica.',
        ]);
    }
}
