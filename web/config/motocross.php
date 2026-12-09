<?php

/*
|--------------------------------------------------------------------------
| Configuración del negocio "Motos para disfrutar"
|--------------------------------------------------------------------------
|
| Fuente ÚNICA de verdad para las reglas de la pista de motocross. Cualquier
| validación, vista o servicio debe leer de aquí para no duplicar los
| horarios, precios o límites por todo el código.
|
*/

return [

    // Horas válidas de los turnos (formato H:i). Sábados y domingos.
    'slot_times' => ['10:00', '11:00', '12:00', '13:00'],

    // Días de la semana permitidos (ISO-8601: 6 = sábado, 7 = domingo).
    'allowed_weekdays' => [6, 7],

    // Aforo máximo de pilotos por turno.
    'max_per_slot' => (int) env('RESERVATION_MAX_PER_SLOT', 5),

    // Antelación máxima (en días) con la que se puede reservar.
    'max_advance_days' => (int) env('RESERVATION_MAX_ADVANCE_DAYS', 30),

    // Precio base de una tanda y moneda.
    'price' => (float) env('RESERVATION_PRICE', 50.00),
    'currency' => env('RESERVATION_CURRENCY', 'EUR'),

    // Porcentaje de señal cuando el piloto paga solo una parte ("deposit").
    'deposit_percent' => (int) env('RESERVATION_DEPOSIT_PERCENT', 20),

    // Pistas públicas de motocross que se muestran en el mapa de "Ubicación".
    // Coordenadas y horarios según sus fichas en mxcircuit.es (consultadas en diciembre de 2026).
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

    // Pasarela de pago: "mock" (simulada) o "stripe" (Stripe Checkout, modo pruebas).
    'payment_driver' => env('PAYMENT_DRIVER', 'mock'),

    // Minutos que una reserva pendiente de pago bloquea su moto y su plaza.
    // Stripe exige que una sesión de Checkout dure al menos 30 minutos.
    'payment_hold_minutes' => (int) env('PAYMENT_HOLD_MINUTES', 30),

    // Datos del aviso legal y la política de privacidad.
    'legal' => [
        'owner' => env('LEGAL_OWNER', 'Damián Jesús Muiño Zalazar'),
        'updated' => '9 de diciembre de 2026',
    ],

    // Buzón del negocio: envía las confirmaciones y recibe el formulario de contacto.
    'contact_email' => env('CONTACT_EMAIL', 'reservas@exileware.com'),

    // Interruptores de los servicios simulados.
    'mock' => [
        'payment' => (bool) env('MOCK_PAYMENT_ENABLED', true),
        'email' => (bool) env('MOCK_EMAIL_ENABLED', true),
    ],

];
