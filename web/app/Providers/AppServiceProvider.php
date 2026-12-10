<?php

namespace App\Providers;

use App\Services\Chatbot\AnthropicChatModel;
use App\Services\Chatbot\ChatModel;
use App\Services\Chatbot\OllamaChatModel;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Modelo del asistente: Ollama o Claude Haiku. Los tests usan uno falso.
        $this->app->bind(ChatModel::class, fn () => config('chatbot.driver') === 'anthropic'
            ? new AnthropicChatModel
            : new OllamaChatModel);
    }

    public function boot(): void
    {
        // Límite del asistente por visitante, por minuto y por día.
        RateLimiter::for('chatbot', function (Request $request) {
            $tooMany = fn () => response()->json([
                'reply' => 'Has enviado muchos mensajes seguidos. Espera un poco antes de volver a preguntar.',
                'status' => 'rate_limited',
            ], 429);

            return [
                Limit::perMinute((int) config('chatbot.per_minute', 6))->by('min:'.$request->ip())->response($tooMany),
                Limit::perDay((int) config('chatbot.per_day', 40))->by('day:'.$request->ip())->response($tooMany),
            ];
        });

        // Límite del formulario de contacto para que no se use para spam.
        RateLimiter::for('contacto', fn (Request $request) => [
            Limit::perMinute(3)->by('min:'.$request->ip()),
            Limit::perDay(10)->by('day:'.$request->ip()),
        ]);

        // URLs en español: /reservas/crear y /reservas/{reserva}/editar
        Route::resourceVerbs([
            'create' => 'crear',
            'edit' => 'editar',
        ]);

        // En producción va detrás del Apache del servidor, que hace el HTTPS.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
