<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class buzon_general extends Model
{

    use SoftDeletes;

    protected $table = "buzon_general";

    protected $connection = "Quadrahosting_sqlserver";
}
