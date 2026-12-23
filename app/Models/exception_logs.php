<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class exception_logs extends Model
{
    use SoftDeletes;

    protected $table = 'exception_logs';

    protected $fillable = [
        'user_id',
        'user_name',
        'mensaje',
        'linea',
        'archivo',
    ];

    protected $connection = 'Quadrahosting_sqlserver';
}
