<?php

namespace App\Services\Chatbot;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * Modelo local con Ollama en mi equipo. En producción llega por un túnel SSH inverso
 * a 127.0.0.1:11434 del servidor, sin abrir puertos.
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
        // Si el modelo devuelve razonamiento, no se enseña.
        $text = trim(preg_replace('~<think>.*?(</think>|$)~s', '', $text) ?? '');

        return new ChatReply(
            text: $text,
            stopReason: $response->json('done_reason') === 'length' ? 'max_tokens' : 'end_turn',
            inputTokens: (int) $response->json('prompt_eval_count', 0),
            outputTokens: (int) $response->json('eval_count', 0),
        );
    }
}
