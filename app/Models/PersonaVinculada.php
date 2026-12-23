<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PersonaVinculada extends Model
{
    protected $table = "TPERSONAVINCULACIONES";

//    protected $dates = ['fhasta','hdesde'];

    protected $connection = 'oracle';


}
