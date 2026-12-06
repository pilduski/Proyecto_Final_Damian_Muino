<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Si el administrador bloquea a un usuario que YA tiene sesión abierta, en su
 * siguiente petición se cierra automáticamente y se le envía al login con
 * mensaje. Para sesiones de cookie (web) y para tokens Sanctum (API).
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isBlocked()) {
            if ($request->is('api/*') || $request->expectsJson()) {
                // Revocar el token Bearer usado en esta petición.
                if (method_exists($user, 'currentAccessToken') && $user->currentAccessToken()) {
                    $user->currentAccessToken()->delete();
                }

                return response()->json([
                    'success' => false,
                    'message' => 'Tu cuenta está bloqueada. Contacta con el administrador.',
                ], 403);
            }

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'Tu cuenta está bloqueada. Contacta con el administrador.']);
        }

        return $next($request);
    }
}
