<?php

/*
|--------------------------------------------------------------------------
| Asistente virtual (chatbot)
|--------------------------------------------------------------------------
|
| Todo lo que limita al asistente está aquí para poder ajustarlo sin tocar
| código. Con CHATBOT_ENABLED=false (o sin motor configurado) el widget no aparece.
|
*/

return [

    // Interruptor general (apagado de emergencia).
    'enabled' => (bool) env('CHATBOT_ENABLED', false),

    // Motor: "ollama" (modelo local en el equipo del desarrollador, gratis)
    // o "anthropic" (Claude Haiku por API, de pago).
    'driver' => env('CHATBOT_DRIVER', 'ollama'),

    'ollama' => [
        // En producción, el túnel SSH inverso publica Ollama en el propio servidor.
        'url' => env('OLLAMA_URL', 'http://127.0.0.1:11434'),
        'model' => env('OLLAMA_MODEL', 'qwen3.5:9b'),
        // Cargar el modelo en frío desde disco puede tardar más de un minuto.
        'timeout_seconds' => (int) env('OLLAMA_TIMEOUT', 90),
        // Tiempo que el modelo se queda en la GPU tras el último mensaje.
        'keep_alive' => env('OLLAMA_KEEP_ALIVE', '2h'),
    ],

    'api_key' => env('ANTHROPIC_API_KEY'),
    'model' => env('CHATBOT_MODEL', 'claude-haiku-4-5'),

    // Respuestas cortas: abaratan y reducen lo que el modelo puede "inventar".
    'max_output_tokens' => (int) env('CHATBOT_MAX_OUTPUT_TOKENS', 400),

    // Tiempo máximo de espera a Anthropic y reintentos del SDK.
    'timeout_seconds' => (float) env('CHATBOT_TIMEOUT', 20),
    'max_retries' => 1,

    // Entrada del usuario.
    'max_input_chars' => 500,

    // Turnos (pregunta + respuesta) que se recuerdan en la sesión.
    'max_history_turns' => 6,

    // Límites de uso por visitante (IP) y tope global diario.
    'per_minute' => (int) env('CHATBOT_PER_MINUTE', 6),
    'per_day' => (int) env('CHATBOT_PER_DAY', 40),
    'global_per_day' => (int) env('CHATBOT_GLOBAL_PER_DAY', 500),

    // Dominios a los que el asistente puede enlazar; el resto se quita de la respuesta.
    'allowed_link_hosts' => [
        'motos.exileware.com',
        'www.google.com',
        'maps.google.com',
        'mxcircuit.es',
        'cartamamxpark.com',
    ],
];
