<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('movimiento_inventarios', function (Blueprint $table) {
            $table->id('mov_id');
            $table->unsignedBigInteger('mov_producto_id'); // FK a productos
            $table->unsignedBigInteger('mov_ubicacion_id'); // FK a ubicaciones
            
            $table->timestamp('mov_fecha')->useCurrent(); 
            
            // 'VENTA', 'COMPRA', 'TRASLADO_SALIDA', 'TRASLADO_ENTRADA', 'AJUSTE_POSITIVO'
            $table->string('mov_tipo', 30);
            
            $table->integer('mov_cantidad'); // (Positivo para entradas, negativo para salidas)
            $table->unsignedBigInteger('mov_referencia_id')->nullable(); 
            $table->timestamps();

            $table->foreign('mov_producto_id')->references('prod_id')->on('productos')->onDelete('cascade');
            $table->foreign('mov_ubicacion_id')->references('ubi_id')->on('ubicaciones')->onDelete('cascade');
        });
    }

    public function down(): void {
        Schema::dropIfExists('movimiento_inventarios');
    }
};