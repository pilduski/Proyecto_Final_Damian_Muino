<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hasta cuándo una reserva "pendiente de pago" bloquea su moto y su plaza.
     * Pasado ese momento se libera sola (ver Reservation::releaseExpiredHolds).
     */
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->timestamp('payment_expires_at')->nullable()->after('payment_status');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropColumn('payment_expires_at');
        });
    }
};
