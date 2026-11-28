<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('revistas', function (Blueprint $table) {
            // Una revista en preparación (convocatoria abierta) no se ve en el sitio ni sus columnas
            $table->boolean('publicada')->default(false)->after('portada');
            $table->date('cierre_columnas')->nullable()->after('publicada');
        });

        DB::table('revistas')->update(['publicada' => true]);

        Schema::create('columnista_revista', function (Blueprint $table) {
            $table->id();
            $table->foreignId('columnista_id')->constrained('columnistas')->cascadeOnDelete();
            $table->foreignId('revista_id')->constrained('revistas')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['columnista_id', 'revista_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('columnista_revista');

        Schema::table('revistas', function (Blueprint $table) {
            $table->dropColumn(['publicada', 'cierre_columnas']);
        });
    }
};
