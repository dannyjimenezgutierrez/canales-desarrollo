<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cuentas extends Model
{
    protected $table = "TCUENTA";


    protected $hidden = [

    ];


    protected $dates = ['FPROCESO', 'FCONTABLE', 'FVALOR'];

    protected $connection = 'oracle';

}
