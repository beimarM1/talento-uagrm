<?php

use App\Actions\Evaluacion\CalificarDimensiones16Pf;
use App\Models\ResultadoPrueba;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('talento.resultado_prueba', function (Blueprint $table) {
            $table->boolean('valido_psicometrico')->default(true)->after('calificado_en');
            $table->string('motivo_invalidez_psicometrica', 64)->nullable()->after('valido_psicometrico');
        });

        DB::table('talento.prueba')
            ->whereIn('codigo', ['16PF_FORMA_A', '16PF_FORMA_B'])
            ->update(['limite_preguntas' => 187]);

        $ids16Pf = DB::table('talento.prueba')
            ->whereIn('codigo', ['16PF_FORMA_A', '16PF_FORMA_B'])
            ->pluck('id');

        if ($ids16Pf->isEmpty()) {
            return;
        }

        $resultadoIds = DB::table('talento.resultado_prueba as r')
            ->join('talento.proceso_prueba as pp', 'pp.id', '=', 'r.proceso_prueba_id')
            ->whereIn('pp.prueba_id', $ids16Pf)
            ->pluck('r.id');

        DB::table('talento.resultado_prueba')
            ->whereIn('id', $resultadoIds)
            ->update([
                'valido_psicometrico' => false,
                'motivo_invalidez_psicometrica' => CalificarDimensiones16Pf::MOTIVO_INVALIDO_ANTERIOR,
            ]);

        /** @var CalificarDimensiones16Pf $calificador */
        $calificador = app(CalificarDimensiones16Pf::class);

        ResultadoPrueba::query()
            ->whereIn('id', $resultadoIds)
            ->whereNotNull('intento_id')
            ->orderBy('id')
            ->each(function (ResultadoPrueba $resultado) use ($calificador): void {
                $calificador->recalcularResultado($resultado);
            });
    }

    public function down(): void
    {
        Schema::table('talento.resultado_prueba', function (Blueprint $table) {
            $table->dropColumn(['valido_psicometrico', 'motivo_invalidez_psicometrica']);
        });
    }
};