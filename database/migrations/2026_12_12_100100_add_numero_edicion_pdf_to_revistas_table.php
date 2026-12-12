<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('revistas', function (Blueprint $table) {
            $table->unsignedSmallInteger('numero')->nullable()->after('id');      // vacío = especial
            $table->string('edicion', 40)->nullable()->after('numero');           // «Diciembre 2025»: lo que dice la portada
            $table->string('pdf')->nullable()->after('portada');                  // nombre del archivo en Ediciones/
        });
    }

    public function down(): void
    {
        Schema::table('revistas', function (Blueprint $table) {
            $table->dropColumn(['numero', 'edicion', 'pdf']);
        });
    }
};
