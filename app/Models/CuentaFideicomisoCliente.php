<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class CuentaFideicomisoCliente extends Model
{
    use SoftDeletes;

    protected $connection = "Quadrahosting_sqlserver";
    protected $table = 'cuenta_fideicomiso_cliente';

    protected $fillable = [
        'cod_cli', 'cta_ccuenta', 'tipo', 'estado_cuenta', 'divisa', 'descripcion',
        'fecha_apertura', 'monto'
    ];

    protected $cast = [
        'fecha_apertura_dmy' => 'datetime:d-m-Y'
    ];

    public function persona()
    {
        return $this->belongsTo(\App\Models\TPersona::class, 'cod_cli', 'cpersona');
    }

    public function clienteAcceso()
    {
        return $this->belongsTo(\App\Models\Clientesacceso::class, 'cod_cli', 'acceso_cod_cli');
    }
    
    public function nombreCuenta()
    {
        return $this->belongsTo(\App\Models\NombreCuentaFideicomiso::class, 'nombre_cuenta_fideicomiso_id', 'id');
    }

    public $timestamps = true;

}