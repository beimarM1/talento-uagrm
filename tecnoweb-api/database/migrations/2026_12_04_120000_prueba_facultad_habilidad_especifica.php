<?php

use App\Enums\FamiliaPrueba;
use App\Support\Migraciones\Talento;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('talento.prueba_facultad', function (Blueprint $table) {
            $table->integer('prueba_id');
            $table->integer('facultad_id');
            Talento::timestamps($table);

            $table->primary(['prueba_id', 'facultad_id']);
            $table->foreign('prueba_id', 'fk_prueba_facultad_prueba')->references('id')->on('talento.prueba')->cascadeOnDelete();
            $table->foreign('facultad_id', 'fk_prueba_facultad_facultad')->references('id')->on('talento.facultad')->cascadeOnDelete();
            $table->index('facultad_id', 'ix_prueba_facultad_facultad');
            $table->comment('Libros HABILIDAD_ESPECIFICA por facultad (sin vínculo por carrera)');
        });

        Talento::finalizar('prueba_facultad');

        DB::table('talento.prueba_facultad')->insertUsing(
            ['prueba_id', 'facultad_id', 'created_at', 'updated_at'],
            DB::table('talento.prueba_carrera as pc')
                ->join('talento.carrera as c', 'c.id', '=', 'pc.carrera_id')
                ->join('talento.prueba as p', 'p.id', '=', 'pc.prueba_id')
                ->where('p.familia', FamiliaPrueba::HabilidadEspecifica->value)
                ->selectRaw('distinct pc.prueba_id, c.facultad_id, now(), now()'),
        );

        DB::table('talento.prueba_carrera')
            ->whereIn('prueba_id', function ($consulta): void {
                $consulta->select('id')->from('talento.prueba')->where('familia', FamiliaPrueba::HabilidadEspecifica->value);
            })
            ->delete();
    }

    public function down(): void
    {
        Schema::dropIfExists('talento.prueba_facultad');
    }
};