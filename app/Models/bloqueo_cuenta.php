<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class bloqueo_cuenta extends Model
{
    use SoftDeletes;

    protected $table = 'bloqueo_cuenta';
    protected $connection = 'Quadrahosting_sqlserver';
}
