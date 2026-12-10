<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();

            // Dueño de la reserva y moto elegida.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('motorbike_id')->constrained()->cascadeOnDelete();

            // Turno: fecha y hora.
            $table->date('reservation_date');
            $table->time('reservation_time');

            $table->text('comments')->nullable();

            // Pago: señal o total, y estado.
            $table->enum('payment_type', ['deposit', 'full']);
            $table->enum('payment_status', ['pending', 'paid', 'failed', 'mock_paid'])
                  ->default('pending');
            $table->decimal('payment_amount', 8, 2)->default(0);  // importe efectivamente cobrado
            $table->decimal('total_price', 8, 2)->default(0);     // precio total del paseo

            // Avisos enviados.
            $table->boolean('confirmation_email_sent')->default(false);
            $table->boolean('confirmation_whatsapp_sent')->default(false);

            $table->softDeletes(); // permite "cancelar" sin perder el histórico de pagos/avisos
            $table->timestamps();

            // Una moto por turno se comprueba en ReservationService. No hay UNIQUE porque
            // con soft delete una reserva cancelada dejaría el turno ocupado.
            $table->index(['reservation_date', 'reservation_time']);
            $table->index(['motorbike_id', 'reservation_date', 'reservation_time'], 'reservations_motorbike_slot_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
