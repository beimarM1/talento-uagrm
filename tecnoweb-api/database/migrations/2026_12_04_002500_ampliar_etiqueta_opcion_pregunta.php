<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE talento.opcion_pregunta ALTER COLUMN etiqueta TYPE varchar(16)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE talento.opcion_pregunta ALTER COLUMN etiqueta TYPE char(1)');
    }
};