<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TPersonaDirecciones extends Model
{
    protected $table = "TPERSONADIRECCIONES";

    protected $dates = ['fhasta', 'hdesde'];

    protected $connection = 'oracle';
}
