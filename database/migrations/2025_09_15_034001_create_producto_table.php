<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('productos', function (Blueprint $table) {
            $table->id('prod_id');

            $table->string('prod_sku', 50)->nullable()
                  ->comment('Código SKU o nombre usado para búsquedas');

            $table->string('prod_nombre', 100);
            $table->decimal('prod_precio', 10, 2);
            $table->decimal('prod_costo_estimado', 10, 2);

            // FK subcategoría
            $table->unsignedBigInteger('prod_subcategoria');
            $table->foreign('prod_subcategoria')
                  ->references('subcat_id')
                  ->on('subcategorias')
                  ->onDelete('cascade');

            // FK estado producto
            $table->unsignedBigInteger('prod_estado');
            $table->foreign('prod_estado')
                  ->references('epro_id')
                  ->on('estado_producto')
                  ->onDelete('cascade');

            // FK devolución (opcional)
            $table->unsignedBigInteger('prod_devolucion')->nullable();
            $table->foreign('prod_devolucion')
                  ->references('devo_id')
                  ->on('devolucion')
                  ->onDelete('set null');

            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('productos');
    }
};
