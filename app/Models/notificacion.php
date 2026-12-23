<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class notificacion extends Model
{

    use SoftDeletes;

    protected $table = "notificacion";

    protected $connection = "Quadrahosting_sqlserver";
}
