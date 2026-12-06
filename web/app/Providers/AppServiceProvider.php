<?php

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // URLs de los resource controllers en español:
        //   /reservas/crear  y  /reservas/{reserva}/editar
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
