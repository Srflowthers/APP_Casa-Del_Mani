<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SubcategoriaSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('subcategorias')->insert([
            // ESTUCHES (cat_id = 1)
            ['subcat_nombre' => 'Estuches clásicos', 'subcat_categoria' => 1, 'estado' => 1],
            ['subcat_nombre' => 'Cosmetiqueros', 'subcat_categoria' => 1, 'estado' => 1],
            ['subcat_nombre' => 'Estuches enrollables', 'subcat_categoria' => 1, 'estado' => 1],

            // MONEDEROS (cat_id = 2)
            ['subcat_nombre' => 'Monederos de felpa', 'subcat_categoria' => 2, 'estado' => 1],
            ['subcat_nombre' => 'Monederos de mezclilla', 'subcat_categoria' => 2, 'estado' => 1],

            // BILLETERA (cat_id = 3)
            ['subcat_nombre' => 'Billeteras de dos cuerpos', 'subcat_categoria' => 3, 'estado' => 1],
            ['subcat_nombre' => 'Billeteras de tres cuerpos', 'subcat_categoria' => 3, 'estado' => 1],
            ['subcat_nombre' => 'Tabaqueras', 'subcat_categoria' => 3, 'estado' => 1],

            // BOLSOS (cat_id = 4)
            ['subcat_nombre' => 'Alforjas', 'subcat_categoria' => 4, 'estado' => 1],
            ['subcat_nombre' => 'Bolsos materos', 'subcat_categoria' => 4, 'estado' => 1],
            ['subcat_nombre' => 'Portamat yoga', 'subcat_categoria' => 4, 'estado' => 1],
            ['subcat_nombre' => 'Totebags', 'subcat_categoria' => 4, 'estado' => 1],
            ['subcat_nombre' => 'Bolsos para tejido', 'subcat_categoria' => 4, 'estado' => 1],
            ['subcat_nombre' => 'Mochilas', 'subcat_categoria' => 4, 'estado' => 1],

            // ACCESORIOS (cat_id = 5)
            ['subcat_nombre' => 'Scrunchies básicos', 'subcat_categoria' => 5, 'estado' => 1],
            ['subcat_nombre' => 'Scrunchies decorativos', 'subcat_categoria' => 5, 'estado' => 1],
            ['subcat_nombre' => 'Cintillos', 'subcat_categoria' => 5, 'estado' => 1],
            ['subcat_nombre' => 'Prendedores / trabas', 'subcat_categoria' => 5, 'estado' => 1],
            ['subcat_nombre' => 'Sombreros', 'subcat_categoria' => 5, 'estado' => 1],

            // DECO HOGAR (cat_id = 6)
            ['subcat_nombre' => 'Delantales', 'subcat_categoria' => 6, 'estado' => 1],
            ['subcat_nombre' => 'Textiles de mesa', 'subcat_categoria' => 6, 'estado' => 1],
            ['subcat_nombre' => 'Decoración', 'subcat_categoria' => 6, 'estado' => 1],

            // TEJIDOS (cat_id = 7)
            ['subcat_nombre' => 'Prendas Tejidas', 'subcat_categoria' => 7, 'estado' => 1],

            // INSUMOS Y HERRAMIENTAS (cat_id = 8)
            ['subcat_nombre' => 'Costuras', 'subcat_categoria' => 8, 'estado' => 1],
            ['subcat_nombre' => 'Manualidades', 'subcat_categoria' => 8, 'estado' => 1],

            // OTROS PRODUCTOS (cat_id = 9)
            ['subcat_nombre' => 'Artículos únicos', 'subcat_categoria' => 9, 'estado' => 1],
        ]);
    }
}
