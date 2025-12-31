<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TipoUsuarioSeeder extends Seeder
{
    public function run()
    {
        DB::table('tipo_usuario')->insert([
            ['tipo_id' => 1, 'tipo_nombre' => 'Admin', 'tipo_descripcion' => 'Administrador del sistema'],
            ['tipo_id' => 2, 'tipo_nombre' => 'Encargado de Producción', 'tipo_descripcion' => 'Gestión de producción'],
            ['tipo_id' => 3, 'tipo_nombre' => 'Vendedor', 'tipo_descripcion' => 'Gestión de ventas'],
        ]);
    }
}
