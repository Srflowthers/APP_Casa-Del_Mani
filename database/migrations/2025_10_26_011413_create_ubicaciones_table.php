<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUbicacionesTable extends Migration
{
    public function up()
    {
        Schema::create('ubicaciones', function (Blueprint $table) {
            $table->id('ubi_id'); // PK
            $table->string('ubi_nombre');
            $table->string('ubi_direccion');
            $table->string('ubi_tipo'); // TIENDA o BODEGA
            $table->boolean('ubi_estado')->default(1); // 1 = activo, 0 = inactivo
        });
    }

    public function down()
    {
        Schema::dropIfExists('ubicaciones');
    }
}
;
