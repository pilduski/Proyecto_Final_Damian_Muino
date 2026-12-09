<?php

namespace App\Http\Controllers\Api;

use App\Http\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Autenticación de la API mediante Laravel Sanctum (tokens personales).
 * La app Android guarda el token y lo envía en "Authorization: Bearer <token>".
 */
class AuthController extends Controller
{
    use ApiResponses;

    /** POST /api/register */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'role' => 'user',
            'password' => $request->password, // hasheado por el cast 'hashed'
            'privacy_accepted_at' => now(),
        ]);

        $token = $user->createToken('api')->plainTextToken;

        return $this->ok([
            'user' => new UserResource($user),
            'token' => $token,
        ], 'Registro correcto', 201);
    }

    /** POST /api/login */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return $this->fail('Credenciales incorrectas.', null, 401);
        }

        $token = $user->createToken('api')->plainTextToken;

        return $this->ok([
            'user' => new UserResource($user),
            'token' => $token,
        ], 'Sesión iniciada');
    }

    /** POST /api/logout — revoca el token usado en la petición. */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->ok(null, 'Sesión cerrada');
    }

    /** GET /api/user — datos del usuario autenticado. */
    public function user(Request $request): JsonResponse
    {
        return $this->ok(new UserResource($request->user()));
    }
}
