<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class cmu_posic_usdt extends Model
{
    protected $table = "cmu_posic_usdt";

    protected $primaryKey = 'id';

    protected $fillable = [
        'cliente_id',
        'cliente_nombre',
        'exchange_id',
        'exchange_nombre',
        'tipo_trx',
        'monto',
        'moneda',
        'referencia',
        'tasa',
        'intercambio',
        'intercambio_moneda'
    ];

    public function cliente(){
        return $this->hasOne('App\Models\Clientesacceso','acceso_cod_cli','cliente_id');
    }

    protected $connection = 'Quadrahosting_sqlserver';

    public $timestamps = true;
}
