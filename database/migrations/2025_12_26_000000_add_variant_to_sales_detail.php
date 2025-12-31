<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::table('detalle_ventas', function (Blueprint $table) {
            $table->string('dev_variante', 100)->nullable()->after('dev_cantidad');
        });
    }

    public function down()
    {
        Schema::table('detalle_ventas', function (Blueprint $table) {
            $table->dropColumn('dev_variante');
        });
    }
};
