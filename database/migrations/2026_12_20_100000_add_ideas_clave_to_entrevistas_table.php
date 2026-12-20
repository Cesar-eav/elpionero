<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Ideas clave de cada entrevista: hasta tres frases que se muestran antes del texto */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entrevistas', function (Blueprint $table) {
            $table->json('ideas_clave')->nullable()->after('cargo');
        });
    }

    public function down(): void
    {
        Schema::table('entrevistas', function (Blueprint $table) {
            $table->dropColumn('ideas_clave');
        });
    }
};
