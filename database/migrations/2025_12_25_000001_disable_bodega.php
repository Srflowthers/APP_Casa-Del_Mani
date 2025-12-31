<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up()
    {
        // Desactivar cualquier ubicación que no sea 'Tienda' (y esté activa)
        // Para cumplir con "solo tienda existe"
        DB::table('ubicaciones')
            ->where('ubi_nombre', '!=', 'Tienda')
            ->update(['ubi_estado' => 0]);

        // Asegurar que Tienda esté activa
        DB::table('ubicaciones')
            ->where('ubi_nombre', 'Tienda')
            ->update(['ubi_estado' => 1]);
    }

    public function down()
    {
        // No revertir automáticamente porque no sabemos el estado anterior exacto
    }
};
