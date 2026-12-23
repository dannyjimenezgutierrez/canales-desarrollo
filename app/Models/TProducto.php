<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TProducto extends Model
{
    protected $table = "TPRODUCTO";

    protected $dates = ['fhasta','hdesde'];

    protected $connection = 'oracle';
//    protected $connection = 'Quadrahosting_sqlserver';

}
