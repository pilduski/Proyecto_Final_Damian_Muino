<?php

namespace Database\Seeders;

use App\Models\Motorbike;
use Illuminate\Database\Seeder;

class MotorbikeSeeder extends Seeder
{
    public function run(): void
    {
        // 8 motos con datos fijos (6 operativas, 2 averiadas) para que el ejercicio
        // sea reproducible. Las fotos son recursos públicos del repo (public/images/motorbikes),
        // elegidas para que concuerden con el modelo de cada moto. Origen: Wikimedia Commons
        // (ver public/images/motorbikes/CREDITS.md).
        $motorbikes = [
            ['name' => 'Rayo',     'model' => 'Honda CRF250R',  'manufactured_at' => '2022-04-12', 'is_broken' => false, 'photo' => '/images/motorbikes/rayo.jpg',     'observations' => 'Suave, ideal para iniciación.'],
            ['name' => 'Tronante', 'model' => 'KTM 250 SX-F',   'manufactured_at' => '2021-09-03', 'is_broken' => false, 'photo' => '/images/motorbikes/tronante.jpg', 'observations' => 'Respuesta agresiva, para pilotos avanzados.'],
            ['name' => 'Centella', 'model' => 'Yamaha YZ250F',  'manufactured_at' => '2023-01-20', 'is_broken' => false, 'photo' => '/images/motorbikes/centella.jpg', 'observations' => null],
            ['name' => 'Avispa',   'model' => 'Kawasaki KX250', 'manufactured_at' => '2022-06-30', 'is_broken' => false, 'photo' => '/images/motorbikes/avispa.jpg',   'observations' => 'Muy ágil entre curvas.'],
            ['name' => 'Demonio',  'model' => 'Suzuki RM-Z250', 'manufactured_at' => '2020-03-15', 'is_broken' => false, 'photo' => '/images/motorbikes/demonio.jpg',  'observations' => null],
            ['name' => 'Brisa',    'model' => 'Honda CRF150R',  'manufactured_at' => '2024-07-08', 'is_broken' => false, 'photo' => '/images/motorbikes/brisa.jpg',    'observations' => 'Pequeña, perfecta para empezar.'],
            ['name' => 'Tornado',  'model' => 'KTM 350 SX-F',   'manufactured_at' => '2019-11-25', 'is_broken' => true,  'photo' => '/images/motorbikes/tornado.jpg',  'observations' => 'En taller: cambio de embrague.'],
            ['name' => 'Azabache', 'model' => 'Yamaha YZ450F',  'manufactured_at' => '2021-02-14', 'is_broken' => true,  'photo' => '/images/motorbikes/azabache.jpg', 'observations' => 'Pendiente de revisión completa.'],
        ];

        // updateOrCreate (por nombre) para que sembrar varias veces no duplique.
        foreach ($motorbikes as $motorbike) {
            Motorbike::updateOrCreate(['name' => $motorbike['name']], $motorbike);
        }
    }
}
