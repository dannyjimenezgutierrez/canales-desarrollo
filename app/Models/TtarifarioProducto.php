<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class TtarifarioProducto extends Model
{
    protected $table = "TTARIFARIOPRODUCTO";

    protected $dates = ['FHASTA', 'FDESDE'];

    protected $connection = 'oracle';
}
