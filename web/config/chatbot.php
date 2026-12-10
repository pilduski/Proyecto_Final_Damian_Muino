<?php

// Asistente virtual. Con CHATBOT_ENABLED=false el widget no aparece.

return [

    // Interruptor general.
    'enabled' => (bool) env('CHATBOT_ENABLED', false),

    // ollama (modelo local, gratis) o anthropic (Claude Haiku, de pago).
    'driver' => env('CHATBOT_DRIVER', 'ollama'),

    'ollama' => [
        // En producción el túnel SSH deja Ollama en el propio servidor.
        'url' => env('OLLAMA_URL', 'http://127.0.0.1:11434'),
        'model' => env('OLLAMA_MODEL', 'qwen3.5:9b'),
        // Cargar el modelo en frío puede pasar del minuto.
        'timeout_seconds' => (int) env('OLLAMA_TIMEOUT', 90),
        // Tiempo que el modelo sigue en la GPU tras el último mensaje.
        'keep_alive' => env('OLLAMA_KEEP_ALIVE', '2h'),
    ],

    'api_key' => env('ANTHROPIC_API_KEY'),
    'model' => env('CHATBOT_MODEL', 'claude-haiku-4-5'),

    // Respuestas cortas, para que se invente menos.
    'max_output_tokens' => (int) env('CHATBOT_MAX_OUTPUT_TOKENS', 400),

    // Espera máxima y reintentos con Anthropic.
    'timeout_seconds' => (float) env('CHATBOT_TIMEOUT', 20),
    'max_retries' => 1,

    // Entrada del usuario.
    'max_input_chars' => 500,

    // Preguntas y respuestas que se recuerdan en la sesión.
    'max_history_turns' => 6,

    // Límites por IP y tope diario.
    'per_minute' => (int) env('CHATBOT_PER_MINUTE', 6),
    'per_day' => (int) env('CHATBOT_PER_DAY', 40),
    'global_per_day' => (int) env('CHATBOT_GLOBAL_PER_DAY', 500),

    // Dominios que se pueden enlazar; el resto se quita.
    'allowed_link_hosts' => [
        'motos.exileware.com',
        'www.google.com',
        'maps.google.com',
        'mxcircuit.es',
        'cartamamxpark.com',
    ],
];
