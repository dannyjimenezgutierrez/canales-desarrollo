<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TCuentaCuotas extends Model
{
    protected $table = "TCUENTACUOTAS";

    protected $dates = ['fhasta','hdesde'];

    protected $connection = 'oracle';
//    protected $connection = 'Quadrahosting_sqlserver';
}
