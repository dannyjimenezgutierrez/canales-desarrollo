<?php

use Illuminate\Database\Seeder;

class SysAppsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        /**
         * Aplicaciones
         */
        \App\Models\Sysapps::create([
            'areaid' => 1,
            'nombre' => 'Aplicaciones',
            'descripcion' => 'Administracion de aplicaciones ',
            'status' => true,
            'icon' => 'fa-gears',
            'version' => 0,
            'route' => 'Sysapps.index'
        ]);

        \App\Models\Sysapps::create([
            'areaid' => 1,
            'nombre' => 'Areas',
            'descripcion' => 'Administracion de areas de aplicaciones ',
            'status' => true,
            'icon' => 'fa-gears',
            'version' => 0,
            'route' => 'Sysareas.index'
        ]);

        \App\Models\Sysapps::create([
            'areaid' => 1,
            'nombre' => 'Usuarios',
            'descripcion' => 'Administracion de Usuarios',
            'status' => true,
            'icon' => 'fa-gears',
            'version' => 0,
            'route' => 'User.index'
        ]);

        \App\Models\Sysapps::create([
            'areaid' => 1,
            'nombre' => 'Grupos de usuarios',
            'descripcion' => 'Administracion de grupos de Usuarios',
            'status' => true,
            'icon' => 'fa-gears',
            'version' => 0,
            'route' => 'Groups.index'
        ]);
    }
}
