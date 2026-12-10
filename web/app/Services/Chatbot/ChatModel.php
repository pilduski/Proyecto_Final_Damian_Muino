<?php

namespace App\Services\Chatbot;

/**
 * Modelo que responde en el asistente. Es una interfaz para usar uno falso en los tests.
 */
interface ChatModel
{
    /**
     * @param  list<array{role: 'user'|'assistant', content: string}>  $messages
     */
    public function reply(string $system, array $messages): ChatReply;
}
