<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call([
            EstadoUsuarioSeeder::class,
            TipoUsuarioSeeder::class,
            UsuarioSeeder::class,
                // CategoriaSeeder::class,     // DESACTIVADO POR SOLICITUD
                // SubcategoriaSeeder::class,  // DESACTIVADO POR SOLICITUD
            EstadoProductoSeeder::class,
            DevolucionSeeder::class,
                // ProductoSeeder::class,      // DESACTIVADO (Usando ManiStoreSeeder)
            CanalVentaSeeder::class,
            ManiStoreSeeder::class, // Datos de Tienda de Maní 
        ]);
    }
}
