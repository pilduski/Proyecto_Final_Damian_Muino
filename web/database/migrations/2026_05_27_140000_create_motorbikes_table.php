<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('motorbikes', function (Blueprint $table) {
            $table->id();
            $table->string('name');                          // nombre/apodo de la moto (ej. "Rayo")
            $table->string('model')->nullable();             // modelo/marca (ej. "Honda CRF250R")
            $table->date('manufactured_at')->nullable();     // fecha de fabricación
            $table->string('photo')->nullable();             // ruta o URL de la foto
            $table->boolean('is_broken')->default(false);    // en reparación: no se puede reservar
            $table->text('observations')->nullable();        // observaciones del mecánico
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('motorbikes');
    }
};
