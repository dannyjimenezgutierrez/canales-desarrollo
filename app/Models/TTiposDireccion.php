<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TTiposDireccion extends Model
{
    protected $table = "TTIPOSDIRECCION";

    protected $dates = ['fhasta','hdesde'];

    protected $connection = 'oracle';
//    protected $connection = 'Quadrahosting_sqlserver';


}
