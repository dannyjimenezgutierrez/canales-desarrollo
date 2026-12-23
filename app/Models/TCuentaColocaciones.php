<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TCuentaColocaciones extends Model
{
    protected $table = "TCUENTACOLOCACIONES";

    protected $primaryKey = "CCUENTA";

    protected $dates = ['fhasta','hdesde'];

    protected $connection = 'oracle';
//    protected $connection = 'Quadrahosting_sqlserver';

}
