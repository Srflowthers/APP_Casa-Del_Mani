<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('subcategorias', function (Blueprint $table) {
            $table->id('subcat_id'); // 🔹 autoincremental
            $table->string('subcat_nombre', 50);
            $table->string('subcat_descripcion', 100)->nullable();
            $table->unsignedBigInteger('subcat_categoria'); // 🔹 FK a categorias
            $table->boolean('estado')->default(true);

            $table->foreign('subcat_categoria')
                ->references('cat_id')
                ->on('categorias')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subcategorias');
    }
};
