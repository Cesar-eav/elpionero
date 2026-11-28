<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // revista_id nullable: una columna sin revista es de tema libre
        Schema::table('articulos', function (Blueprint $table) {
            $table->dropForeign(['revista_id']);
        });

        Schema::table('articulos', function (Blueprint $table) {
            $table->unsignedBigInteger('revista_id')->nullable()->change();
            $table->foreign('revista_id')->references('id')->on('revistas')->cascadeOnDelete();

            // borrador | enviada | aprobada | devuelta
            $table->string('estado', 20)->default('borrador')->after('contenido');
            $table->text('nota_editor')->nullable()->after('estado');
            $table->timestamp('enviada_at')->nullable()->after('nota_editor');
            $table->timestamp('aprobada_at')->nullable()->after('enviada_at');
            $table->index('estado');
        });

        // Todo lo que ya estaba publicado sigue publicado
        DB::table('articulos')->update(['estado' => 'aprobada', 'aprobada_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        Schema::table('articulos', function (Blueprint $table) {
            $table->dropIndex(['estado']);
            $table->dropColumn(['estado', 'nota_editor', 'enviada_at', 'aprobada_at']);
        });
    }
};
