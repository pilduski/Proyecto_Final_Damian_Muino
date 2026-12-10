<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Las confirmaciones pasan a ir solo por email: se quitan los avisos de WhatsApp.
     */
    public function up(): void
    {
        DB::table('notification_logs')->where('channel', 'whatsapp')->delete();

        Schema::table('notification_logs', function (Blueprint $table) {
            $table->enum('channel', ['email'])->default('email')->change();
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->dropColumn('confirmation_whatsapp_sent');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->boolean('confirmation_whatsapp_sent')->default(false)->after('confirmation_email_sent');
        });

        Schema::table('notification_logs', function (Blueprint $table) {
            $table->enum('channel', ['email', 'whatsapp'])->change();
        });
    }
};
