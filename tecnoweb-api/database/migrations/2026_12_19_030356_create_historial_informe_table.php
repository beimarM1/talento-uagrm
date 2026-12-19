<?php

use App\Support\Migraciones\Talento;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('talento.historial_informe', function (Blueprint $table): void {
            $table->id()->generatedAs()->always();
            $table->bigInteger('postulacion_id');
            $table->bigInteger('usuario_id');
            $table->bigInteger('destinatario_id');
            $table->string('destinatario');
            $table->string('estado', 12);
            $table->text('observaciones')->nullable();
            $table->jsonb('contenido')->nullable();
            Talento::timestamps($table);
            $table->foreign('postulacion_id')->references('id')->on('talento.postulacion');
            $table->foreign('usuario_id')->references('id')->on('talento.usuario');
            $table->foreign('destinatario_id')->references('id')->on('talento.usuario');
            $table->unique(['postulacion_id', 'estado']);
            $table->index('usuario_id');
            $table->index('destinatario_id');
        });

        Talento::finalizar('historial_informe', [
            'ck_historial_informe_estado' => Talento::en('estado', ['GENERADO', 'REVISADO', 'APROBADO', 'DESPACHADO', 'RECIBIDO']),
            'ck_historial_informe_contenido' => "(estado = 'GENERADO') = (contenido IS NOT NULL)",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('talento.historial_informe');
    }
};
