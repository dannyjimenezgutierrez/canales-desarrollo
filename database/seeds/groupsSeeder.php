<?php

use Illuminate\Database\Seeder;

class groupsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        \App\Models\Groups::create([
            'id' => 1,
            'nombre' => 'Administracion'
        ]);

        \App\Models\Groups::create([
            'id' => 2,
            'nombre' => 'Gerencia'
        ]);

        \App\Models\Groups::create([
            'id' => 3,
            'nombre' => 'Cumplimiento'
        ]);

        \App\Models\Groups::create([
            'id' => 4,
            'nombre' => 'Atención al cliente'
        ]);

        \App\Models\Groups::create([
            'id' => 5,
            'nombre' => 'Operaciones'
        ]);
    }
}
