<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DevolucionSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('devolucion')->insert([
            ['devo_nombre' => 'Pendiente'], // id = 1
            ['devo_nombre' => 'Aceptada'],  // id = 2
            ['devo_nombre' => 'Rechazada'], // id = 3
        ]);
    }
}
