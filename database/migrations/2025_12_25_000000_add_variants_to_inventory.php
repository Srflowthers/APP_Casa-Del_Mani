<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up()
    {
        // 1. Modificar tabla inventarios
        if (!Schema::hasColumn('inventarios', 'inv_variante')) {
            Schema::table('inventarios', function (Blueprint $table) {
                $table->string('inv_variante', 100)->nullable()->after('inv_ubicacion_id');
            });
        }

        // Eliminar restricción antigua (Ya no es necesario, se removió del original)
        /*
        try {
            Schema::table('inventarios', function (Blueprint $table) {
                $table->dropUnique('inv_prod_ubi_var_unique'); // O el nombre que fuera
            });
        } catch (\Exception $e) {}
        */

        try {
            Schema::table('inventarios', function (Blueprint $table) {
                // Ensure we don't duplicate if it already exists (though partial run might have added it)
                $table->unique(['inv_producto_id', 'inv_ubicacion_id', 'inv_variante'], 'inv_prod_ubi_var_unique');
            });
        } catch (\Exception $e) {
            // Ignorar si ya existe
        }

        // 2. Modificar tabla movimiento_inventarios
        if (!Schema::hasColumn('movimiento_inventarios', 'mov_variante')) {
            Schema::table('movimiento_inventarios', function (Blueprint $table) {
                $table->string('mov_variante', 100)->nullable()->after('mov_ubicacion_id');
            });
        }

        // 3. Asegurar existencia de ubicación 'Tienda' y eliminar 'Bodega' si se requiere
        if (DB::table('ubicaciones')->where('ubi_nombre', 'Tienda')->doesntExist()) {
            DB::table('ubicaciones')->insert([
                'ubi_nombre' => 'Tienda',
                'ubi_direccion' => 'Dirección Principal',
                'ubi_tipo' => 'TIENDA',
                'ubi_estado' => 1
                // No timestamps as the table doesn't have them
            ]);
        }
    }

    public function down()
    {
        Schema::disableForeignKeyConstraints();
        Schema::table('inventarios', function (Blueprint $table) {
            try {
                $table->dropUnique('inv_prod_ubi_var_unique');
            } catch (\Exception $e) {
            }

            if (Schema::hasColumn('inventarios', 'inv_variante')) {
                $table->dropColumn('inv_variante');
            }
        });
        Schema::enableForeignKeyConstraints();

        Schema::table('movimiento_inventarios', function (Blueprint $table) {
            if (Schema::hasColumn('movimiento_inventarios', 'mov_variante')) {
                $table->dropColumn('mov_variante');
            }
        });
    }
};
