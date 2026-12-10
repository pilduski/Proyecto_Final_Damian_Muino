<?php

// Datos y reglas de la pista. Todo el código los lee de aquí.

return [

    // Horas de los turnos (H:i).
    'slot_times' => ['10:00', '11:00', '12:00', '13:00'],

    // Días permitidos (ISO: 6 sábado, 7 domingo).
    'allowed_weekdays' => [6, 7],

    // Aforo máximo de pilotos por turno.
    'max_per_slot' => (int) env('RESERVATION_MAX_PER_SLOT', 5),

    // Días máximos de antelación.
    'max_advance_days' => (int) env('RESERVATION_MAX_ADVANCE_DAYS', 30),

    // Precio de una tanda y moneda.
    'price' => (float) env('RESERVATION_PRICE', 50.00),
    'currency' => env('RESERVATION_CURRENCY', 'EUR'),

    // Porcentaje de la señal.
    'deposit_percent' => (int) env('RESERVATION_DEPOSIT_PERCENT', 20),

    // Pistas públicas del mapa de Ubicación. Datos de sus fichas en mxcircuit.es (diciembre 2026).
    'public_tracks' => [
        [
            'name' => 'Cártama MX Park',
            'town' => 'Cártama (Málaga)',
            'lat' => 36.732739,
            'lng' => -4.657111,
            'hours' => 'Sábados y domingos, 9:00–14:00',
            'info' => 'https://mxcircuit.es/en/tracks/cartama-mx-park',
        ],
        [
            'name' => 'MX Los Valles',
            'town' => 'Alozaina (Málaga)',
            'lat' => 36.724376,
            'lng' => -4.862637,
            'hours' => 'Todos los días, 9:00–14:00',
            'info' => 'https://mxcircuit.es/en/tracks/mx-los-valles-alozaina',
        ],
    ],

    // Pago: mock (simulado) o stripe (Stripe Checkout, modo pruebas).
    'payment_driver' => env('PAYMENT_DRIVER', 'mock'),

    // Minutos que una reserva pendiente de pago guarda la moto (Stripe pide mínimo 30).
    'payment_hold_minutes' => (int) env('PAYMENT_HOLD_MINUTES', 30),

    // Aviso legal y privacidad.
    'legal' => [
        'owner' => env('LEGAL_OWNER', 'Damián Jesús Muiño Zalazar'),
        'updated' => '10 de diciembre de 2026',
    ],

    // Atención al piloto en la página de Ubicación. Teléfono ficticio (proyecto académico);
    // pilotos@exileware.com es un alias del buzón de reservas.
    'pilot_support' => [
        'phone' => env('PILOT_SUPPORT_PHONE', '951 000 000'),
        'email' => env('PILOT_SUPPORT_EMAIL', 'pilotos@exileware.com'),
        'hours' => 'Sábados y domingos de 9:30 a 14:00',
        'weekdays' => 'De lunes a viernes, por email; respondemos en 24 horas',
        'place' => 'Caseta de la entrada de la pista',
    ],

    // Buzón que envía las confirmaciones y recibe el formulario de contacto.
    'contact_email' => env('CONTACT_EMAIL', 'reservas@exileware.com'),

    // Vídeo de la portada (YouTube, modo de privacidad mejorada). Sin id no se muestra.
    'home_video' => [
        'youtube_id' => env('HOME_VIDEO_ID', 'azqPQzTWq_s'),
        'title' => 'Motocross Extrem Circuit Cartama',
        'author' => 'Wolfgang Schmerer',
    ],

    // Interruptores del pago simulado y del email.
    'mock' => [
        'payment' => (bool) env('MOCK_PAYMENT_ENABLED', true),
        'email' => (bool) env('MOCK_EMAIL_ENABLED', true),
    ],

];
