<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('devolucion', function (Blueprint $table) {
            $table->id('devo_id'); // PK autoincremental
            $table->string('devo_nombre', 15);
        });
    }

    public function down(): void {
        Schema::dropIfExists('devolucion');
    }
};
