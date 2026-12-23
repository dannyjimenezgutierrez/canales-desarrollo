<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class regiones_us extends Model
{
    protected $table = "regiones_us";

    protected $connection = 'Quadrahosting_sqlserver';

    protected $timestamp = true;

    protected $fillable = [
        'estado',
        'codigo'
    ];
}
