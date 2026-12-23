<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Persona extends Model
{
    protected $table = "TPERSONA";

    protected $dates = ['fhasta','hdesde'];

    protected $connection = 'oracle';

    public function cuentas()
    {
        return $this->belongsTo(TCuenta::class);
    }


}
