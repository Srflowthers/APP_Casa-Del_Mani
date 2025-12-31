<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\CanalVenta;

class CanalVentaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $canales = [
            ['canalv_nombre' => 'Instagram'],
            ['canalv_nombre' => 'Facebook'],
            ['canalv_nombre' => 'Tienda'],
        ];

        foreach ($canales as $canal) {
            CanalVenta::firstOrCreate($canal);
        }
    }
}
