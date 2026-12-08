<?php

namespace App\Services\Chatbot;

/**
 * El modelo de lenguaje que responde al asistente. Separado en una interfaz
 * para que los tests usen uno falso y no gasten llamadas a la API.
 */
interface ChatModel
{
    /**
     * @param  list<array{role: 'user'|'assistant', content: string}>  $messages
     */
    public function reply(string $system, array $messages): ChatReply;
}
