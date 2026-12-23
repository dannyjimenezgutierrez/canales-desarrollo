<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class Tpersonasviculaciones extends Model
{
    protected $table = "TPERSONAVINCULACIONES";

    protected $dates = ['FHASTA', 'FDESDE'];

    protected $connection = 'oracle';
}
