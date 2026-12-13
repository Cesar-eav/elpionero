<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lo que tenía Cable a Tierra y les faltaba a las columnas: resumen, portada, video y más de una firma */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articulos', function (Blueprint $table) {
            $table->text('resumen')->nullable();
            $table->string('imagen')->nullable();
            $table->string('imagen_desktop')->nullable();
            $table->string('video_youtube')->nullable();
        });

        // Quienes firman además de `columnista_id`
        Schema::create('articulo_coautor', function (Blueprint $table) {
            $table->foreignId('articulo_id')->constrained('articulos')->cascadeOnDelete();
            $table->foreignId('columnista_id')->constrained('columnistas')->restrictOnDelete();
            $table->unsignedTinyInteger('orden')->default(0);
            $table->primary(['articulo_id', 'columnista_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('articulo_coautor');
        Schema::table('articulos', function (Blueprint $table) {
            $table->dropColumn(['resumen', 'imagen', 'imagen_desktop', 'video_youtube']);
        });
    }
};
