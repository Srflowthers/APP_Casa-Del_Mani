<?php


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('inventarios', function (Blueprint $table) {
            $table->id('inv_id');
            $table->unsignedBigInteger('inv_producto_id'); // FK a Producto
            $table->unsignedBigInteger('inv_ubicacion_id'); // FK a Ubicacion
            $table->integer('inv_cantidad')->default(0); // <-- Recomendado
            $table->integer('inv_stock_minimo')->default(0); // <-- La regla de "stock grave"

            // Evita que insertes el mismo producto dos veces en la misma ubicación
            // $table->unique(['inv_producto_id', 'inv_ubicacion_id']); // ELIMINADO POR SOPORTE DE VARIANTES

            $table->timestamps();

            // --- LAS FKs ---
            // (Asumo que tu tabla de productos se llama 'productos' y su PK es 'prod_id')
            $table->foreign('inv_producto_id')->references('prod_id')->on('productos')->onDelete('cascade');
            $table->foreign('inv_ubicacion_id')->references('ubi_id')->on('ubicaciones')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventarios');
    }
};