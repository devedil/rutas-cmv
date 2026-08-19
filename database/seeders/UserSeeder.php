<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Usuario Administrador
        $admin = User::firstOrCreate(
            ['email' => 'admin@admin.com'], // Evita duplicados al re-ejecutar
            [
                'name'     => 'Administrador del Sistema',
                'password' => Hash::make('12345678'), // Cambia esta contraseña por seguridad
                'telefono' => '04140000000',
                'activo'   => true,
            ]
        );

        // Si ya usas roles de Spatie, puedes asignárselo así (opcional):
        if (Role::where('name', 'admin')->where('guard_name', 'web')->exists()) {
            $admin->assignRole('admin');
        }

        // 2. Usuario Estándar / Operador
        $usuario = User::firstOrCreate(
            ['email' => 'rutas@cmv.com'],
            [
                'name'     => 'Usuario Operador',
                'password' => Hash::make('12345678'),
                'telefono' => '04240000000',
                'activo'   => true,
            ]
        );

        if (Role::where('name', 'operador')->where('guard_name', 'web')->exists()) {
            $usuario->assignRole('operador');
        }
    }
}