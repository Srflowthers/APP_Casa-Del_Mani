<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planificaciones', function (Blueprint $table) {
            $table->bigIncrements('plan_id'); // PK autoincremental
            $table->string('plan_nombre', 255);
            $table->date('plan_fecha_inicial');
            $table->date('plan_fecha_final');
            $table->string('plan_descripcion', 1000)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planificaciones');
    }
};
