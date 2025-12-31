<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategoriaSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('categorias')->insert([
            [
                'cat_nombre' => 'ESTUCHES',
                'cat_descripcion' => 'Estuches y cosmetiqueros',
                'estado' => 1,
            ],
            [
                'cat_nombre' => 'MONEDEROS',
                'cat_descripcion' => 'Monederos de distintos materiales',
                'estado' => 1,
            ],
            [
                'cat_nombre' => 'BILLETERA',
                'cat_descripcion' => 'Billeteras y tabaqueras',
                'estado' => 1,
            ],
            [
                'cat_nombre' => 'BOLSOS',
                'cat_descripcion' => 'Bolsos, mochilas y totebags',
                'estado' => 1,
            ],
            [
                'cat_nombre' => 'ACCESORIOS',
                'cat_descripcion' => 'Scrunchies, cintillos, sombreros, prendedores',
                'estado' => 1,
            ],
            [
                'cat_nombre' => 'DECO HOGAR',
                'cat_descripcion' => 'Textiles y decoración para el hogar',
                'estado' => 1,
            ],
            [
                'cat_nombre' => 'TEJIDOS',
                'cat_descripcion' => 'Prendas tejidas artesanales',
                'estado' => 1,
            ],
            [
                'cat_nombre' => 'INSUMOS Y HERRAMIENTAS',
                'cat_descripcion' => 'Insumos de costura y manualidades',
                'estado' => 1,
            ],
            [
                'cat_nombre' => 'OTROS PRODUCTOS',
                'cat_descripcion' => 'Artículos únicos y variados',
                'estado' => 1,
            ],
        ]);
    }
}
