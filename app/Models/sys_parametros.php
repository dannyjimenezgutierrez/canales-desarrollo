<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class sys_parametros extends Model
{
    protected $table = 'sys_parametros';

    protected $fillable = [
        'nombre',
        'valor',
        'status',
        'tipo',
        'rango',
        'rangomin',
        'rangomax'
    ];

    protected $connection = 'Quadrahosting_sqlserver';

    protected $timestamp = true;
}
