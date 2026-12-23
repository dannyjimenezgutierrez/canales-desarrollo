<?php

use Illuminate\Database\Seeder;

class SysAreasSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        \App\Models\Sysareas::create([
            'nombre' => 'Administracion',
            'descripcion' => 'Administracion',
            'status' => true,
            'icon' => 'fa-desktop',
        ]);
    }
}
