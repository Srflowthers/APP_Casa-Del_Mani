<?php
// Archivo: ..._create_lista_precio_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Esta tabla ahora es la "Maestra" de la oferta
        Schema::create('lista_precio', function (Blueprint $table) {
            $table->id('listap_id'); // PK

            // Nombre para identificar la lista (Ej: "Oferta Verano 2025")
            $table->string('listap_nombre', 100);

            // Porcentaje de descuento/aumento (Ej: 25.00 para 25%)
            $table->decimal('listap_porcentaje', 5, 2);

            // Fechas de vigencia
            $table->dateTime('listap_fecha_inicio');
            $table->dateTime('listap_fecha_final');

            // Eliminamos las columnas de precio y producto de aquí

            $table->softDeletes(); // Inactivar en lugar de eliminar
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lista_precio');
    }
};