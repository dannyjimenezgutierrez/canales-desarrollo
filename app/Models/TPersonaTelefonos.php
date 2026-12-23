<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TPersonaTelefonos extends Model
{
    protected $table = "TPERSONATELEFONOS";

    protected $dates = ['fhasta', 'hdesde'];

    protected $connection = 'oracle';
}
