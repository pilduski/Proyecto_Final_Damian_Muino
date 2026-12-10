<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Si se bloquea a un usuario con la sesión abierta, en la siguiente petición
 * se le saca (sesión web o token Sanctum).
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isBlocked()) {
            if ($request->is('api/*') || $request->expectsJson()) {
                // Revoca el token de esta petición.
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
