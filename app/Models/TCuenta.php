<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TCuenta extends Model
{
    protected $table = "TCUENTA";

    protected $dates = ['fhasta','hdesde'];

    protected $connection = 'oracle';
//    protected $connection = 'Quadrahosting_sqlserver';

    public function colocaciones()
    {
        return $this->belongsTo('\App\Models\TCuentaColocaciones', 'CCUENTA', 'CCUENTA');
    }

    public function saldos()
    {
        return $this->belongsTo('\App\Models\TSaldos', 'CCUENTA', 'CCUENTA');
    }

    public function cuentatasas()
    {
        return $this->belongsTo('\App\Models\TCuentaCategoriasTasas', 'CCUENTA', 'CCUENTA');
    }

    public function persona()
    {
        return $this->belongsTo('\App\Models\Persona', 'CPERSONA_CLIENTE', 'CPERSONA');
    }

    public function producto()
    {
        return $this->belongsTo('\App\Models\TProducto', 'CPRODUCTO', 'CPRODUCTO');
    }

    public function cuentacuotas()
    {
        return $this->belongsTo('\App\Models\TCuentaCuotas', 'CCUENTA', 'CCUENTA');
    }
}
