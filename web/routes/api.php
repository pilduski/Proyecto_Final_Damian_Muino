<?php

use App\Http\Controllers\Api\Admin\MotorbikeController as AdminMotorbikeController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AvailabilityController;
use App\Http\Controllers\Api\MotorbikeController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\StripeWebhookController;
use Illuminate\Support\Facades\Route;

// API REST de la app Android. Autenticación con Sanctum (token Bearer).

// Públicas
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Webhook de Stripe: se comprueba la firma, no lleva token.
Route::post('/stripe/webhook', StripeWebhookController::class);

// Con token
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Motos (solo lectura)
    Route::get('/motorbikes', [MotorbikeController::class, 'index']);
    Route::get('/motorbikes/{motorbike}', [MotorbikeController::class, 'show']);

    // Disponibilidad de un turno
    Route::get('/availability', [AvailabilityController::class, 'index']);
    Route::get('/calendar', [AvailabilityController::class, 'calendar']);

    // Reservas
    Route::apiResource('reservations', ReservationController::class);

    // URL de pago de Stripe; la app la abre en el navegador.
    Route::post('/reservations/{reservation}/checkout', [ReservationController::class, 'checkout']);

    // Solo admin
    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::post('/motorbikes', [AdminMotorbikeController::class, 'store']);
        Route::match(['put', 'patch'], '/motorbikes/{motorbike}', [AdminMotorbikeController::class, 'update']);
        Route::delete('/motorbikes/{motorbike}', [AdminMotorbikeController::class, 'destroy']);
    });
});
