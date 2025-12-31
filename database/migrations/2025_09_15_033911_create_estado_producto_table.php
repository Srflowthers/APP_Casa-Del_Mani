<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('estado_producto', function (Blueprint $table) {
            $table->id('epro_id'); // PK autoincremental
            $table->string('epro_nombre', 15);
        });
    }

    public function down(): void {
        Schema::dropIfExists('estado_producto');
    }
};
