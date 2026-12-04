<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('talento.configuracion_familia', function (Blueprint $table) {
            $table->unsignedSmallInteger('libros_por_postulante')->default(1)->after('tiempo_pregunta_seg');
        });

        DB::table('talento.configuracion_familia')->update(['libros_por_postulante' => 1]);

        DB::statement('ALTER TABLE talento.configuracion_familia ADD CONSTRAINT ck_configuracion_familia_libros CHECK (libros_por_postulante BETWEEN 0 AND 20)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE talento.configuracion_familia DROP CONSTRAINT IF EXISTS ck_configuracion_familia_libros');

        Schema::table('talento.configuracion_familia', function (Blueprint $table) {
            $table->dropColumn('libros_por_postulante');
        });
    }
};