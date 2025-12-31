<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('categorias', function (Blueprint $table) {
            $table->id('cat_id'); // 🔹 autoincremental (BIGINT UNSIGNED AUTO_INCREMENT)
            $table->string('cat_nombre', 50);
            $table->string('cat_descripcion', 100)->nullable();
            $table->boolean('estado')->default(true); // ✅ activo/inactivo
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categorias');
    }
};
