<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('talento.prueba_carrera');
    }

    public function down(): void
    {
        // La asignación de habilidad específica quedó solo en prueba_facultad.
    }
};