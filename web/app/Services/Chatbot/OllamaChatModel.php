<?php

namespace App\Services\Chatbot;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * Modelo local servido por Ollama en el equipo del desarrollador.
 *
 * En producción el servidor no ve el equipo directamente: un túnel SSH inverso
 * (abierto desde el equipo) publica Ollama en 127.0.0.1:11434 del servidor.
 * Así Ollama nunca queda expuesto a internet y no hay que abrir puertos.
 */
class OllamaChatModel implements ChatModel
{
    public function reply(string $system, array $messages): ChatReply
    {
        try {
            $response = Http::baseUrl(rtrim((string) config('chatbot.ollama.url'), '/'))
                ->connectTimeout(3)
                ->timeout((int) config('chatbot.ollama.timeout_seconds', 90))
                ->post('/api/chat', [
                    'model' => (string) config('chatbot.ollama.model'),
                    'stream' => false,
                    'think' => false,          // sin razonamiento: respuestas cortas y rápidas
                    'keep_alive' => (string) config('chatbot.ollama.keep_alive', '2h'), // se queda en la GPU entre mensajes
                    'messages' => array_merge([['role' => 'system', 'content' => $system]], $messages),
                    'options' => [
                        'num_predict' => (int) config('chatbot.max_output_tokens', 400),
                        'temperature' => 0.2, // poca creatividad: menos datos inventados
                    ],
                ])
                ->throw();
        } catch (ConnectionException|RequestException $e) {
            throw new ChatModelUnavailable('El modelo local no responde', previous: $e);
        }

        $text = (string) $response->json('message.content', '');
        // Por si el modelo razona igualmente: nunca se enseña su razonamiento.
        $text = trim(preg_replace('~<think>.*?(</think>|$)~s', '', $text) ?? '');

        return new ChatReply(
            text: $text,
            stopReason: $response->json('done_reason') === 'length' ? 'max_tokens' : 'end_turn',
            inputTokens: (int) $response->json('prompt_eval_count', 0),
            outputTokens: (int) $response->json('eval_count', 0),
        );
    }
}
