<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes_columnista', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->string('correo', 150)->nullable();
            $table->string('whatsapp', 30)->nullable();
            $table->text('sobre_mi')->nullable();
            $table->string('tema_propuesto', 255)->nullable();
            // pendiente | contactada | aceptada | descartada
            $table->string('estado', 20)->default('pendiente');
            $table->foreignId('columnista_id')->nullable()->constrained('columnistas')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_columnista');
    }
};
