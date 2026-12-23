<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Productos extends Model
{
    protected $table = "TPRODUCTO";


    protected $hidden = [

    ];


    protected $dates = ['FHASTA', 'FDESDE'];

    protected $connection = 'oracle';

}
