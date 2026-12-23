<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class movimientos_fideicomiso extends Model
{
    use SoftDeletes;

    protected $connection = "Quadrahosting_sqlserver";
    protected $table = 'movimientos_fideicomiso';
}
