<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Este es el NUEVO archivo (add_procesado_to_...)
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('lista_precio', function (Blueprint $table) {
            // Esta columna nos dirá si el scheduler ya procesó esta oferta vencida.
            $table->boolean('listap_procesado')
                  ->default(false)
                  ->after('listap_fecha_final'); // La pone después de la fecha final
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lista_precio', function (Blueprint $table) {
            $table->dropColumn('listap_procesado');
        });
    }
};