<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pais extends Model
{
    protected $table = "TPAISES";

    protected $dates = ['fhasta','hdesde'];

    protected $connection = 'oracle';


}
