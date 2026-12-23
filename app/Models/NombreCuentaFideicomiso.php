<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class NombreCuentaFideicomiso extends Model
{
    use SoftDeletes;

    protected $connection = "Quadrahosting_sqlserver";
    protected $table = 'nombre_cuenta_fideicomiso';

    protected $fillable = ['nombre'];

    public $timestamps = true;

}