<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Movimientos extends Model
{
    protected $table = "tmovimientos";

    protected $dates = ['fproceso', 'fcontable', 'fvalor'];

    protected $connection = 'oracle';


}
