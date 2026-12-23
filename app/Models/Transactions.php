<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transactions extends Model
{
    protected $table = "transactions";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id', 'uuid', 'mti', 'fecha', 'hora', 'referencia', 'tipo_tarjeta', 'numero_tarjeta', 'titular_tarjeta', 'cedula_tarjeta', 'vence_tarjeta', 'cvv_tarjeta', 'codafi', 'terminal', 'lote', 'monto', 'respuesta_codigo', 'respuesta_fecha', 'respuesta_hora', 'respuesta_numero', 'tran_key', 'resp_key'
    ];

}
