<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\MotorbikeController as AdminMotorbikeController;
use App\Http\Controllers\Admin\ReservationController as AdminReservationController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\ReservationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas WEB — "Motos para disfrutar"
|--------------------------------------------------------------------------
*/

// --- Web pública ---
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/servicios', [HomeController::class, 'servicios'])->name('servicios');
Route::get('/ubicacion', [HomeController::class, 'ubicacion'])->name('ubicacion');
Route::get('/contacto', [HomeController::class, 'contacto'])->name('contacto');
Route::post('/contacto', [HomeController::class, 'contactoEnviar'])
    ->middleware('throttle:contacto')->name('contacto.enviar');

// --- Información legal ---
Route::get('/aviso-legal', [LegalController::class, 'avisoLegal'])->name('aviso-legal');
Route::get('/privacidad', [LegalController::class, 'privacidad'])->name('privacidad');
Route::get('/cookies', [LegalController::class, 'cookies'])->name('cookies');

// Vuelta desde Stripe cuando el pago se abrió en la app (el navegador del móvil no tiene sesión).
Route::get('/app/pago/{estado}', [HomeController::class, 'appPago'])
    ->whereIn('estado', ['completado', 'cancelado'])
    ->name('app.pago');

// --- Asistente virtual (Claude Haiku), con límite de uso por visitante ---
Route::middleware('throttle:chatbot')->group(function () {
    Route::post('/asistente/mensaje', [ChatbotController::class, 'message'])->name('chatbot.message');
    Route::post('/asistente/reiniciar', [ChatbotController::class, 'reset'])->name('chatbot.reset');
});

// --- Autenticación (invitados) ---
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
    Route::get('/registro', [RegisterController::class, 'create'])->name('register');
    Route::post('/registro', [RegisterController::class, 'store']);
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// --- Área de usuario autenticado ---
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Disponibilidad de un turno para el formulario (AJAX).
    Route::get('/reservas/disponibilidad', [ReservationController::class, 'availability'])
        ->name('reservas.disponibilidad');

    // Pago con Stripe Checkout: ir a pagar, volver tras pagar o tras cancelar el pago.
    Route::get('/reservas/pago/completado', [ReservationController::class, 'paymentCompleted'])
        ->name('reservas.pago.completado');
    Route::get('/reservas/{reserva}/pagar', [ReservationController::class, 'pay'])
        ->name('reservas.pagar');
    Route::get('/reservas/{reserva}/pago-cancelado', [ReservationController::class, 'paymentCancelled'])
        ->name('reservas.pago.cancelado');

    // /reservas, /reservas/crear, /reservas/{reserva}/editar ...
    Route::resource('reservas', ReservationController::class)
        ->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])
        ->names('reservas');
});

// --- Panel de administración ---
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::resource('motos', AdminMotorbikeController::class)->names('motos');

    Route::resource('reservas', AdminReservationController::class)
        ->only(['index', 'show', 'edit', 'update', 'destroy'])
        ->names('reservas');

    // Gestión de usuarios.
    Route::get('usuarios', [AdminUserController::class, 'index'])->name('usuarios.index');
    Route::get('usuarios/{usuario}/editar', [AdminUserController::class, 'edit'])->name('usuarios.edit');
    Route::put('usuarios/{usuario}', [AdminUserController::class, 'update'])->name('usuarios.update');
    Route::put('usuarios/{usuario}/password', [AdminUserController::class, 'updatePassword'])->name('usuarios.password');
    Route::post('usuarios/{usuario}/bloquear', [AdminUserController::class, 'block'])->name('usuarios.block');
    Route::post('usuarios/{usuario}/desbloquear', [AdminUserController::class, 'unblock'])->name('usuarios.unblock');
    Route::delete('usuarios/{usuario}', [AdminUserController::class, 'destroy'])->name('usuarios.destroy');
});
