<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class buzon_general_archivos extends Model
{

    use SoftDeletes;

    protected $table = "buzon_general_archivos";

    protected $connection = "Quadrahosting_sqlserver";
}
