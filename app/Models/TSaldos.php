<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TSaldos extends Model
{
    protected $table = "TSALDOS";

    protected $dates = ['fhasta','hdesde'];

    protected $connection = 'oracle';
//    protected $connection = 'Quadrahosting_sqlserver';

}
