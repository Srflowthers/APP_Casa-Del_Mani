<?php
// Archivo: ..._create_detalle_lista_precio_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Esta es la tabla "Pivote" que conecta productos y listas
        Schema::create('detalle_lista_precio', function (Blueprint $table) {
            
            // FK a la tabla lista_precio
            $table->unsignedBigInteger('delis_lista_precio');
            
            // FK a la tabla productos
            $table->unsignedBigInteger('delis_producto');
            
            // El precio "congelado" que discutimos
            $table->decimal('delis_precio_original_historico', 10, 2);

            // 1. Clave Primaria Compuesta
            // Evita que el mismo producto esté 2 veces en la misma lista
            $table->primary(
                ['delis_lista_precio', 'delis_producto'],
                'pk_detalle_lista_precio' // Nombre opcional para la PK
            );

            // 2. Definición de Claves Foráneas
            $table->foreign('delis_lista_precio')
                  ->references('listap_id')
                  ->on('lista_precio')
                  ->onDelete('cascade'); // Si borras la lista, se borra el detalle
                  
            $table->foreign('delis_producto')
                  ->references('prod_id')
                  ->on('productos') // Asumo que tu tabla de productos se llama 'productos'
                  ->onDelete('cascade'); // Si borras el producto, se borra el detalle
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detalle_lista_precio');
    }
};