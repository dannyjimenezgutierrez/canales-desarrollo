<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Saldos extends Model
{
    protected $table = "TSALDOS";
    
    protected $dates = ['FHASTA', 'FDESDE'];

    protected $connection = 'oracle';
}
