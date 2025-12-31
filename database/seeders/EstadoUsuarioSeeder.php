<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EstadoUsuarioSeeder extends Seeder
{
    public function run()
    {
        DB::table('estado_usuario')->insert([
            ['estu_id' => 1, 'estu_nombre' => 'Activo'],
            ['estu_id' => 2, 'estu_nombre' => 'Inactivo'],
        ]);
    }
}

