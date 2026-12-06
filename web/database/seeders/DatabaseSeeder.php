<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Datos de ejemplo coherentes para poder probar todo el flujo:
     *  - 1 administrador.
     *  - 3 usuarios normales de prueba.
     *  - 8 motos (6 operativas, 2 averiadas)  -> MotorbikeSeeder.
     *  - Reservas futuras y una pasada     -> ReservationSeeder.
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

        // Usuarios normales de prueba.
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
