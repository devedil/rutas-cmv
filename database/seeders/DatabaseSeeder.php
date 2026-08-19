<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
 public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class, // 1º Se crean roles y permisos
            UserSeeder::class,                // 2º Se crean los usuarios y se les asignan
        ]);
    }

    
}
