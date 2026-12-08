<?php

namespace App\Services\Chatbot;

use Anthropic\Client;

/** Claude Haiku a través del SDK oficial de Anthropic para PHP. */
class AnthropicChatModel implements ChatModel
{
    private ?Client $client = null;

    private function client(): Client
    {
        return $this->client ??= new Client(
            apiKey: (string) config('chatbot.api_key'),
            requestOptions: [
                'timeout' => (float) config('chatbot.timeout_seconds', 20),
                'maxRetries' => (int) config('chatbot.max_retries', 1),
            ],
        );
    }

    public function reply(string $system, array $messages): ChatReply
    {
        $message = $this->client()->messages->create(
            model: (string) config('chatbot.model', 'claude-haiku-4-5'),
            maxTokens: (int) config('chatbot.max_output_tokens', 400),
            // Instrucciones fijas al principio y cacheadas: se repiten en cada mensaje.
            system: [
                ['type' => 'text', 'text' => $system, 'cacheControl' => ['type' => 'ephemeral']],
            ],
            messages: $messages,
        );

        $text = '';
        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $text .= $block->text;
            }
        }

        return new ChatReply(
            text: $text,
            stopReason: $message->stopReason,
            inputTokens: $message->usage->inputTokens,
            outputTokens: $message->usage->outputTokens,
        );
    }
}
