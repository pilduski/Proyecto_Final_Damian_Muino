<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Solo deja pasar al rol admin. Alias "admin" en bootstrap/app.php, para el panel y /api/admin.
 */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isAdmin()) {
            // JSON en la API, 403 normal en la web.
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
