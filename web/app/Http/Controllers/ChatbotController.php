<?php

namespace App\Http\Controllers;

use App\Services\Chatbot\ChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Asistente virtual de la web.
 * POST /asistente/mensaje   → responde a una pregunta
 * POST /asistente/reiniciar → borra la conversación de la sesión
 */
class ChatbotController extends Controller
{
    public function message(Request $request, ChatbotService $chatbot): JsonResponse
    {
        abort_unless(ChatbotService::isAvailable(), 404);

        $validated = $request->validate([
            // Margen sobre el límite real: el servicio da el mensaje amable si se pasa.
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $result = $chatbot->ask($request->session(), $validated['message'], (string) $request->ip());

        return response()->json($result);
    }

    public function reset(Request $request, ChatbotService $chatbot): JsonResponse
    {
        abort_unless(ChatbotService::isAvailable(), 404);

        $chatbot->reset($request->session());

        return response()->json(['status' => 'ok']);
    }
}
