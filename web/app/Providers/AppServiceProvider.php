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
        // Motor del asistente: modelo local (Ollama) o Claude Haiku. Los tests usan uno falso.
        $this->app->bind(ChatModel::class, fn () => config('chatbot.driver') === 'anthropic'
            ? new AnthropicChatModel
            : new OllamaChatModel);
    }

    public function boot(): void
    {
        // URLs de los resource controllers en español:
        //   /reservas/crear  y  /reservas/{reserva}/editar
        // Límite del asistente por visitante: mensajes por minuto y por día.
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

        // Formulario de contacto: evita que se use para mandar correo masivo.
        RateLimiter::for('contacto', fn (Request $request) => [
            Limit::perMinute(3)->by('min:'.$request->ip()),
            Limit::perDay(10)->by('day:'.$request->ip()),
        ]);

        Route::resourceVerbs([
            'create' => 'crear',
            'edit' => 'editar',
        ]);

        // En producción la app corre tras un reverse-proxy Apache que termina
        // el HTTPS. Forzamos el esquema https para que los enlaces y assets
        // (CSS, formularios) se generen correctamente como https://.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
