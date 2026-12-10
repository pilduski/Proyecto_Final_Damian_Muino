<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Datos de ejemplo: un admin, tres pilotos, ocho motos y algunas reservas.
     */
    public function run(): void
    {
        // Administrador.
        User::updateOrCreate(
            ['email' => 'admin@motos.test'],
            [
                'name' => 'Administrador',
                'phone' => '600111222',
                'role' => 'admin',
                'password' => Hash::make('password'),
            ],
        );

        // Pilotos de prueba.
        $users = [
            ['name' => 'Lucía Gómez',   'email' => 'lucia@motos.test',  'phone' => '600333444'],
            ['name' => 'Marcos Pérez',  'email' => 'marcos@motos.test', 'phone' => '600555666'],
            ['name' => 'Sara Ruiz',     'email' => 'sara@motos.test',   'phone' => null],
        ];

        foreach ($users as $u) {
            User::updateOrCreate(
                ['email' => $u['email']],
                [
                    'name' => $u['name'],
                    'phone' => $u['phone'],
                    'role' => 'user',
                    'password' => Hash::make('password'),
                ],
            );
        }

        $this->call([
            MotorbikeSeeder::class,
            ReservationSeeder::class,
        ]);
    }
}
