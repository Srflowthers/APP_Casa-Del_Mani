<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('users')->insert([
            [
                'rut' => '21770550',
                'email' => 'pichulmanjorge9@gmail.com',
                'password' => Hash::make('jorge2025'),
                'usu_tipo' => 1,   // Admin
                'usu_estado' => 1, // Activo
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
