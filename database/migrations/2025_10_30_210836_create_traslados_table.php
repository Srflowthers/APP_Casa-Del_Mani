<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('traslados', function (Blueprint $table) {
            $table->id('tras_id');
            $table->unsignedBigInteger('tras_ubicacion_origen_id');
            $table->unsignedBigInteger('tras_ubicacion_destino_id');
            $table->date('tras_fecha');
            
          
            $table->string('tras_estado', 30)->default('EN_TRANSITO'); // 'EN_TRANSITO', 'COMPLETADO', etc.
            
            $table->timestamps();

            $table->foreign('tras_ubicacion_origen_id')->references('ubi_id')->on('ubicaciones')->onDelete('cascade');
            $table->foreign('tras_ubicacion_destino_id')->references('ubi_id')->on('ubicaciones')->onDelete('cascade');
        });
    }

    public function down(): void {
        Schema::dropIfExists('traslados');
    }
};