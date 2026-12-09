<?php

use App\Http\Controllers\Api\Admin\MotorbikeController as AdminMotorbikeController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AvailabilityController;
use App\Http\Controllers\Api\MotorbikeController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\StripeWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API REST — "Motos para disfrutar"
|--------------------------------------------------------------------------
| Autenticación con Laravel Sanctum (tokens Bearer). La app Android consume
| estas mismas rutas. Documentación completa en docs/api.md.
*/

// --- Públicas (sin token) ---
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Avisos de Stripe (se verifican con la firma del webhook, no con token).
Route::post('/stripe/webhook', StripeWebhookController::class);

// --- Protegidas (requieren token Sanctum) ---
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Motos (lectura para cualquier usuario autenticado).
    Route::get('/motorbikes', [MotorbikeController::class, 'index']);
    Route::get('/motorbikes/{motorbike}', [MotorbikeController::class, 'show']);

    // Disponibilidad de un turno.
    Route::get('/availability', [AvailabilityController::class, 'index']);

    // Reservas (index/show/store/update/destroy).
    Route::apiResource('reservations', ReservationController::class);

    // URL de la página de pago de Stripe para una reserva pendiente (la app la abre en el navegador).
    Route::post('/reservations/{reservation}/checkout', [ReservationController::class, 'checkout']);

    // --- Solo administradores ---
    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::post('/motorbikes', [AdminMotorbikeController::class, 'store']);
        Route::match(['put', 'patch'], '/motorbikes/{motorbike}', [AdminMotorbikeController::class, 'update']);
        Route::delete('/motorbikes/{motorbike}', [AdminMotorbikeController::class, 'destroy']);
    });
});
