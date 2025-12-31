<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('detalle_traslados', function (Blueprint $table) {
            $table->id('det_id');
            $table->unsignedBigInteger('det_traslado_id'); // FK a traslados
            $table->unsignedBigInteger('det_producto_id'); // FK a productos

            $table->integer('det_cantidad');
            $table->timestamps();

            $table->foreign('det_traslado_id')->references('tras_id')->on('traslados')->onDelete('cascade');
            $table->foreign('det_producto_id')->references('prod_id')->on('productos')->onDelete('cascade');
        });
    }

    public function down(): void {
        Schema::dropIfExists('detalle_traslados');
    }
};