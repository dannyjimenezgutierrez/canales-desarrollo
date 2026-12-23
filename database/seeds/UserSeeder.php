<?php

use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        \App\User::create([
            'tipo_usuario_id' => 1,
            'nombre' => 'admin',
            'direccion_1' => '123456789',
            'telefono_1' => '123456789',
            'pais' => '01',
            'estado' => '01',
            'postal' => '0080',
            'cedula' => '123456789',
            'cedula_vencimiento' => \Carbon\Carbon::now()->addMonth(180)->format('Y-m-d'),
            'rif' => '123456789',
            'rif_vencimiento' => \Carbon\Carbon::now()->addMonth(180)->format('Y-m-d'),
            'pasaporte' => '123456789',
            'pasaporte_vencimiento' => \Carbon\Carbon::now()->addMonth(180)->format('Y-m-d'),
            'nacionalidad' => 'VE',
            'genero' => 0,
            'ofertas' => false,
            'terminos' => true,
            'activado_el' => \Carbon\Carbon::now()->format('Y-m-d'),
            'email' => 'luepow@hotmail.com',
            'email_verified_at' => \Carbon\Carbon::now()->format('Y-m-d'),
            'password' => Hash::make('123456789')
        ]);
    }
}
