<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EstadoProductoSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('estado_producto')->insert([
            ['epro_nombre' => 'Activo'],
            ['epro_nombre' => 'Inactivo'],
        ]);
    }
}

