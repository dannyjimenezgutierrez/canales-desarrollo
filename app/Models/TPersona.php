<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TPersona extends Model
{
    protected $table = "TPERSONA";

    protected $dates = ['fhasta', 'hdesde'];

    protected $connection = 'oracle';

//    protected $connection = 'Quadrahosting_sqlserver';

    public function direcciones()
    {
        return $this->hasMany('App\Models\TPersonaDirecciones', 'cpersona', 'cpersona');
    }

}
