<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Limpiar caché de permisos de Spatie
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // ---- Permisos ----
        $permisos = [
            // Viáticos
            'viaticos.solicitar',
            'viaticos.aprobar',
            'viaticos.rendir',
            'viaticos.revisar',
            'viaticos.ver',

            // Combustible
            'combustible.registrar_viaje',
            'combustible.registrar_surtido',
            'combustible.ver',
            'combustible.ver_anomalias',

            // Rutas
            'rutas.planificar',
            'rutas.asignar',
            'rutas.ver',

            // Maestros
            'maestros.gestionar_vehiculos',
            'maestros.gestionar_choferes',
            'maestros.gestionar_baremos',

            // Administración
            'usuarios.gestionar',
        ];

        foreach ($permisos as $permiso) {
            Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'web']);
        }

        // ---- Roles ----
        $admin     = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $gerencia  = Role::firstOrCreate(['name' => 'gerencia', 'guard_name' => 'web']);
        $rutas     = Role::firstOrCreate(['name' => 'rutas', 'guard_name' => 'web']);
        $operador  = Role::firstOrCreate(['name' => 'operador', 'guard_name' => 'web']);

        // Asignación de permisos a roles
        $admin->syncPermissions(Permission::all());
        $gerencia->syncPermissions(Permission::all());

        $rutas->syncPermissions([
            'viaticos.solicitar',
            'viaticos.ver',
            'combustible.ver',
            'rutas.planificar',
            'rutas.asignar',
            'rutas.ver',
        ]);

        $operador->syncPermissions([
            'viaticos.rendir',
            'viaticos.ver',
            'combustible.registrar_viaje',
            'combustible.registrar_surtido',
            'combustible.ver',
            'rutas.ver',
        ]);
    }
}