<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TCuentaCategoriasTasas extends Model
{
    protected $table = "TCUENTACATEGORIASTASAS";

    protected $dates = ['fhasta','hdesde'];

    protected $connection = 'oracle';
//    protected $connection = 'Quadrahosting_sqlserver';

}
