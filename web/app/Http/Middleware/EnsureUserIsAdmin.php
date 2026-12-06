<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Permite el paso solo a usuarios con rol "admin".
 *
 * Se registra con el alias "admin" en bootstrap/app.php y se usa tanto en las
 * rutas web del panel de administración como en las rutas /api/admin/*.
 */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isAdmin()) {
            // Para la API devolvemos JSON; para la web, un 403 normal.
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Acceso restringido a administradores.',
                ], 403);
            }

            abort(403, 'Acceso restringido a administradores.');
        }

        return $next($request);
    }
}
