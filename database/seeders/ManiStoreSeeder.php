<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Producto;
use App\Models\Inventario;
use App\Models\MovimientoInventario;

class ManiStoreSeeder extends Seeder
{
    public function run()
    {
        // -------------------------------------------------------------------------
        // 1. OBTENER UBICACIÓN TIENDA (ÚNICA)
        // -------------------------------------------------------------------------
        $tienda = DB::table('ubicaciones')->where('ubi_nombre', 'Tienda')->first();

        if (!$tienda) {
            $ubiId = DB::table('ubicaciones')->insertGetId([
                'ubi_nombre' => 'Tienda',
                'ubi_direccion' => 'Central',
                'ubi_tipo' => 'TIENDA',
                'ubi_estado' => 1
            ]);
        } else {
            $ubiId = $tienda->ubi_id;
        }

        // Asegurar Estado Producto 1 (Activo)
        if (DB::table('estado_producto')->where('epro_id', 1)->doesntExist()) {
            DB::table('estado_producto')->insert([
                'epro_id' => 1,
                'epro_nombre' => 'Activo'
            ]);
        }

        // -------------------------------------------------------------------------
        // 2. CATEGORÍA: FRUTOS SECOS -> MANÍ
        // -------------------------------------------------------------------------
        $catFrutosId = DB::table('categorias')->insertGetId([
            'cat_nombre' => 'Frutos Secos',
            'cat_descripcion' => 'Maní y otros frutos',
            'estado' => 1 // Cambio a 'estado' según esquema real
        ]);

        $subcatManiId = DB::table('subcategorias')->insertGetId([
            'subcat_categoria' => $catFrutosId, // Cambio a 'subcat_categoria' según esquema real
            'subcat_nombre' => 'Maní',
            'estado' => 1
        ]);

        // PRODUCTO: BOLSA DE MANÍ 100G
        $prodManiId = DB::table('productos')->insertGetId([
            'prod_sku' => 'MANI-100G',
            'prod_nombre' => 'Bolsa de Maní 100g',
            'prod_precio' => 1500,
            'prod_costo_estimado' => 800,
            'prod_subcategoria' => $subcatManiId,
            'prod_estado' => 1,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        $variantesMani = ['Confitado', 'Salado', 'Japonés', 'Merquén'];

        foreach ($variantesMani as $variant) {
            Inventario::create([
                'inv_producto_id' => $prodManiId,
                'inv_ubicacion_id' => $ubiId,
                'inv_variante' => $variant,
                'inv_cantidad' => 50, // Stock inicial ejemplo
                'inv_stock_minimo' => 10
            ]);

            MovimientoInventario::create([
                'mov_producto_id' => $prodManiId,
                'mov_ubicacion_id' => $ubiId,
                'mov_variante' => $variant,
                'mov_tipo' => 'AJUSTE_ENTRADA',
                'mov_cantidad' => 50,
                'mov_fecha' => now()
            ]);
        }

        // -------------------------------------------------------------------------
        // 3. CATEGORÍA: DULCES -> CHOCOLATES -> BOLITAS DE CHOCOLATE
        // -------------------------------------------------------------------------
        $catDulcesId = DB::table('categorias')->insertGetId([
            'cat_nombre' => 'Dulces',
            'cat_descripcion' => 'Confites y chocolates',
            'estado' => 1
        ]);

        $subcatChocoId = DB::table('subcategorias')->insertGetId([
            'subcat_categoria' => $catDulcesId,
            'subcat_nombre' => 'Chocolates',
            'estado' => 1
        ]);

        // PRODUCTO: BOLITAS DE CHOCOLATE
        $prodBolitasId = DB::table('productos')->insertGetId([
            'prod_sku' => 'CHOCO-BALL',
            'prod_nombre' => 'Bolitas de Chocolate',
            'prod_precio' => 2000,
            'prod_costo_estimado' => 1000,
            'prod_subcategoria' => $subcatChocoId,
            'prod_estado' => 1,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        Inventario::create([
            'inv_producto_id' => $prodBolitasId,
            'inv_ubicacion_id' => $ubiId,
            'inv_variante' => null, // Sin variante específica por ahora, o 'Chocolate Leche'
            'inv_cantidad' => 100,
            'inv_stock_minimo' => 20
        ]);

        MovimientoInventario::create([
            'mov_producto_id' => $prodBolitasId,
            'mov_ubicacion_id' => $ubiId,
            'mov_tipo' => 'AJUSTE_ENTRADA',
            'mov_cantidad' => 100,
            'mov_fecha' => now()
        ]);

        // -------------------------------------------------------------------------
        // 4. CATEGORÍA: DULCES -> GOMITAS -> GUSANOS DULCES
        // -------------------------------------------------------------------------
        $subcatGomitasId = DB::table('subcategorias')->insertGetId([
            'subcat_categoria' => $catDulcesId,
            'subcat_nombre' => 'Gomitas',
            'estado' => 1
        ]);

        // PRODUCTO: GUSANOS DULCES
        $prodGusanosId = DB::table('productos')->insertGetId([
            'prod_sku' => 'GOM-GUS',
            'prod_nombre' => 'Gusanos Dulces',
            'prod_precio' => 1200,
            'prod_costo_estimado' => 600,
            'prod_subcategoria' => $subcatGomitasId,
            'prod_estado' => 1,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        Inventario::create([
            'inv_producto_id' => $prodGusanosId,
            'inv_ubicacion_id' => $ubiId,
            'inv_variante' => null,
            'inv_cantidad' => 100,
            'inv_stock_minimo' => 20
        ]);

        MovimientoInventario::create([
            'mov_producto_id' => $prodGusanosId,
            'mov_ubicacion_id' => $ubiId,
            'mov_tipo' => 'AJUSTE_ENTRADA',
            'mov_cantidad' => 100,
            'mov_fecha' => now()
        ]);

        $this->command->info('✅ Base de datos actualizada con: Maní (4 variantes), Bolitas Chocolate y Gusanos Dulces.');
    }
}
