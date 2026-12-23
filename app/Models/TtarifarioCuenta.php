<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class TtarifarioCuenta extends Model
{
    protected $table = "TTARIFARIOCUENTA";

    protected $dates = ['FHASTA', 'FDESDE'];

    protected $connection = 'oracle';
}
