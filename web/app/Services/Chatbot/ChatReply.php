<?php

namespace App\Services\Chatbot;

/** Respuesta del modelo, ya reducida a lo que necesita el asistente. */
final class ChatReply
{
    public function __construct(
        public readonly string $text,
        public readonly ?string $stopReason,
        public readonly int $inputTokens = 0,
        public readonly int $outputTokens = 0,
    ) {}
}
