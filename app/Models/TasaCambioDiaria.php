<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TasaCambioDiaria extends Model
{
    protected $table = 'tasa_cambio_diaria';

    protected $fillable = [
        'fecha_registro',
        'moneda',
        'cotizacion_compra',
        'cotizacion_venta',
        'cotizacion_aplicar_anterior',
        'cotizacion_aplicar',
        'monto_minimo',
        'monto_maximo',
        'cpersona_compania',
        'ctipo_cambio',
        'smoneda_tipo_cambio',
        'version_control',
        'usuario_id',
        'estado',
        'mensaje_core',
        'numero_mensaje',
    ];
}
