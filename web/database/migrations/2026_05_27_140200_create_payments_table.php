<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->cascadeOnDelete();
            $table->string('provider')->default('mock');          // pasarela: "mock"
            $table->enum('payment_type', ['deposit', 'full']);
            $table->decimal('amount', 8, 2);
            $table->string('currency', 3)->default('EUR');
            $table->string('status')->default('mock_paid');       // mock_paid / failed / pending
            $table->string('transaction_reference')->nullable();  // p.ej. MOCK-XXXXXXXX
            $table->json('raw_response')->nullable();             // respuesta JSON simulada de la pasarela
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
